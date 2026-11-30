<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\ConfiguracionCorreo;
use App\Models\Documento;
use App\Models\DocumentosProyecto;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class CertificadoController extends Controller
{
    /**
     * Listado de certificados y documentos registrados en la base de datos.
     */
    public function index(Request $request): View
    {
        /** @var Usuario $currentUser */
        $currentUser = Auth::user();

        $tipos = [
            'solicitud' => 'Solicitud de Proyecto',
            'inscripcion' => 'Ficha de Inscripción',
            'anteproyecto' => 'Anteproyecto Aprobado',
            'mitad_proyecto' => 'Informe Mitad de Proyecto',
            'memoria' => 'Memoria y Certificación Final',
            'otro' => 'Otro Documento',
        ];

        $query = Documento::query()->with('proyectos');

        // Filtro de búsqueda
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('nombre_documento', 'ilike', "%{$search}%")
                    ->orWhere('url_documento', 'ilike', "%{$search}%");
            });
        }

        // Filtro por tipo de documento
        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        // Filtro por proyecto vinculado
        if ($request->filled('id_proyecto')) {
            $idProyecto = (int) $request->input('id_proyecto');
            $query->whereHas('proyectos', function ($q) use ($idProyecto): void {
                $q->where('proyectos.id_proyecto', $idProyecto);
            });
        }

        // Si es Docente Tutor, filtrar únicamente documentos de sus proyectos tutelados (HU-65)
        if ($currentUser->hasRole('Docente Tutor')) {
            $query->whereHas('proyectos', function ($q) use ($currentUser): void {
                $q->where('tutor_id', $currentUser->id_usuario);
            });
        }

        $documentos = $query->orderBy('id_documento', 'asc')->paginate(10)->withQueryString();

        foreach ($documentos as $doc) {
            $baseName = basename((string) $doc->url_documento);
            $doc->tiene_archivo_fisico = ! empty($baseName) && (
                file_exists(storage_path('app/public/documentos/' . $baseName)) ||
                file_exists(public_path('storage/documentos/' . $baseName)) ||
                file_exists(storage_path('app/' . $baseName))
            );
        }

        $proyectosQuery = Proyecto::query();
        if ($currentUser->hasRole('Docente Tutor')) {
            $proyectosQuery->where('tutor_id', $currentUser->id_usuario);
        }
        $proyectos = $proyectosQuery->orderBy('nombre_proyecto')->get();

        return view('certificados.index', [
            'currentUser' => $currentUser,
            'documentos' => $documentos,
            'proyectos' => $proyectos,
            'tipos' => $tipos,
            'search' => $request->input('search', ''),
            'tipoSeleccionado' => $request->input('tipo', ''),
            'proyectoSeleccionado' => $request->input('id_proyecto', ''),
            'configCorreo' => ConfiguracionCorreo::where('id_usuario', $currentUser->id_usuario)->where('activo', true)->first(),
        ]);
    }

    /**
     * Registra un nuevo certificado o documento en la base de datos y lo asocia opcionalmente a un proyecto.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nombre_documento' => ['required', 'string', 'max:255'],
            'url_documento' => ['nullable', 'string', 'max:500'],
            'tipo' => [
                'required',
                'string',
                'in:solicitud,inscripcion,anteproyecto,mitad_proyecto,memoria,otro',
            ],
            'id_proyecto' => ['nullable', 'integer', 'exists:proyectos,id_proyecto'],
        ], [
            'nombre_documento.required' => 'El nombre del certificado o documento es obligatorio.',
            'tipo.required' => 'El tipo de documento es obligatorio.',
            'tipo.in' => 'El tipo de documento seleccionado no es válido.',
            'id_proyecto.exists' => 'El proyecto seleccionado no existe.',
        ]);

        $url = $request->filled('url_documento')
            ? trim((string) $validated['url_documento'])
            : 'https://sigps.ues.edu.sv/storage/certificados/'.Str::slug($validated['nombre_documento']).'-'.time().'.pdf';

        $documento = Documento::create([
            'nombre_documento' => trim($validated['nombre_documento']),
            'url_documento' => $url,
            'tipo' => $validated['tipo'],
            'estado_revision' => 'pendiente_tutor',
        ]);

        if (! empty($validated['id_proyecto'])) {
            DocumentosProyecto::firstOrCreate([
                'id_documento' => $documento->id_documento,
                'id_proyecto' => (int) $validated['id_proyecto'],
            ]);
        }

        return redirect()->route('certificados.index')->with(
            'success',
            "Certificado '{$documento->nombre_documento}' registrado exitosamente en la base de datos."
        );
    }

    /**
     * Muestra la vista de detalles del certificado (Ver).
     */
    public function show(Documento $certificado): View
    {
        /** @var Usuario $currentUser */
        $currentUser = Auth::user();

        $certificado->load(['proyectos.documentos', 'proyectos.tutor', 'proyectos.alumnos']);
        $proyectos = Proyecto::orderBy('nombre_proyecto')->get();

        $proyectoVinculado = $certificado->proyectos->first();
        $trazabilidad = $proyectoVinculado ? $proyectoVinculado->calcularFasesProceso() : null;
        $fases = $trazabilidad['fases'] ?? [];
        $faseActual = $trazabilidad['faseActual'] ?? 1;
        $documentosProyecto = $proyectoVinculado ? $proyectoVinculado->documentos : collect();
        $docsValidosProyecto = $documentosProyecto->filter(fn ($d) => $d->isAprobado());

        $tipos = [
            'solicitud' => 'Solicitud de Proyecto',
            'inscripcion' => 'Ficha de Inscripción',
            'anteproyecto' => 'Anteproyecto Aprobado',
            'mitad_proyecto' => 'Informe Mitad de Proyecto',
            'memoria' => 'Memoria y Certificación Final',
            'otro' => 'Otro Documento',
        ];

        return view('certificados.detalles', [
            'currentUser' => $currentUser,
            'certificado' => $certificado,
            'proyectos' => $proyectos,
            'proyectoVinculado' => $proyectoVinculado,
            'fases' => $fases,
            'faseActual' => $faseActual,
            'documentosProyecto' => $documentosProyecto,
            'docsValidosProyecto' => $docsValidosProyecto,
            'tipos' => $tipos,
            'mode' => 'ver',
        ]);
    }

    /**
     * Muestra la misma vista con campos habilitados para edición.
     */
    public function edit(Documento $certificado): View
    {
        /** @var Usuario $currentUser */
        $currentUser = Auth::user();

        $certificado->load(['proyectos.documentos', 'proyectos.tutor', 'proyectos.alumnos']);
        $proyectos = Proyecto::orderBy('nombre_proyecto')->get();

        $proyectoVinculado = $certificado->proyectos->first();
        $trazabilidad = $proyectoVinculado ? $proyectoVinculado->calcularFasesProceso() : null;
        $fases = $trazabilidad['fases'] ?? [];
        $faseActual = $trazabilidad['faseActual'] ?? 1;
        $documentosProyecto = $proyectoVinculado ? $proyectoVinculado->documentos : collect();
        $docsValidosProyecto = $documentosProyecto->filter(fn ($d) => $d->isAprobado());

        $tipos = [
            'solicitud' => 'Solicitud de Proyecto',
            'inscripcion' => 'Ficha de Inscripción',
            'anteproyecto' => 'Anteproyecto Aprobado',
            'mitad_proyecto' => 'Informe Mitad de Proyecto',
            'memoria' => 'Memoria y Certificación Final',
            'otro' => 'Otro Documento',
        ];

        return view('certificados.detalles', [
            'currentUser' => $currentUser,
            'certificado' => $certificado,
            'proyectos' => $proyectos,
            'proyectoVinculado' => $proyectoVinculado,
            'fases' => $fases,
            'faseActual' => $faseActual,
            'documentosProyecto' => $documentosProyecto,
            'docsValidosProyecto' => $docsValidosProyecto,
            'tipos' => $tipos,
            'mode' => 'editar',
        ]);
    }

    /**
     * Modifica los datos del certificado y su proyecto asociado.
     */
    public function update(Request $request, Documento $certificado): RedirectResponse
    {
        $validated = $request->validate([
            'nombre_documento' => ['required', 'string', 'max:255'],
            'url_documento' => ['nullable', 'string', 'max:500'],
            'tipo' => ['required', 'string', 'in:solicitud,inscripcion,anteproyecto,mitad_proyecto,memoria,otro'],
            'id_proyecto' => ['nullable', 'integer', 'exists:proyectos,id_proyecto'],
            'estado_revision' => ['nullable', 'string', 'in:pendiente_tutor,aprobado_tutor,observado_tutor,aval_carrera,observado_carrera,auditado_ups,certificado_emitido'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'nombre_documento.required' => 'El título o nombre del documento es obligatorio.',
            'tipo.required' => 'El tipo de documento es obligatorio.',
            'id_proyecto.exists' => 'El proyecto seleccionado no existe.',
        ]);

        $url = $request->filled('url_documento')
            ? trim((string) $validated['url_documento'])
            : $certificado->url_documento;

        $estadoAnterior = $certificado->estado_revision;
        $nuevoEstado = $request->filled('estado_revision') ? $validated['estado_revision'] : $certificado->estado_revision;
        $observaciones = $request->has('observaciones') ? trim((string) ($validated['observaciones'] ?? '')) : $certificado->observaciones;

        $updateData = [
            'nombre_documento' => trim($validated['nombre_documento']),
            'url_documento' => $url,
            'tipo' => $validated['tipo'],
            'estado_revision' => $nuevoEstado,
            'observaciones' => $observaciones,
        ];

        if ($request->filled('estado_revision') && $nuevoEstado !== $estadoAnterior) {
            $updateData['fecha_dictamen'] = now();
            if (in_array($nuevoEstado, ['observado_tutor', 'observado_carrera'], true)) {
                $updateData['motivo_rechazo'] = $observaciones;
            } else {
                $updateData['motivo_rechazo'] = null;
            }
        }

        $certificado->update($updateData);

        // Sincronizar proyecto asociado
        if (! empty($validated['id_proyecto'])) {
            $certificado->proyectos()->sync([(int) $validated['id_proyecto']]);
        } else {
            $certificado->proyectos()->detach();
        }

        if ($request->filled('estado_revision') && $nuevoEstado !== $estadoAnterior) {
            $certificado->load('proyectos');
            foreach ($certificado->proyectos as $proy) {
                $proy->actualizarEstadoAutomatico();
            }

            \App\Models\Auditoria::registrar([
                'modulo' => 'documentos',
                'id_entidad' => $certificado->id_documento,
                'tipo_entidad' => 'Documento',
                'accion' => 'cambio_estado',
                'titulo' => "Cambio de Estado de Revisión: '{$certificado->nombre_documento}'",
                'detalles' => "Estado actualizado de '{$estadoAnterior}' a '{$nuevoEstado}'." . ($observaciones ? " Observaciones: {$observaciones}" : ''),
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $nuevoEstado,
            ]);
        }

        return redirect()->route('certificados.show', $certificado)->with(
            'success',
            "Documento '{$certificado->nombre_documento}' actualizado exitosamente."
        );
    }

    /**
     * Auditoría documental visual de sellos y firmas en tinta azul por la UPS (RF-UPS-07, UI-02).
     */
    public function auditarSellos(Request $request, Documento $certificado): RedirectResponse
    {
        $estadoAnterior = $certificado->estado_revision;

        if ($request->input('accion') === 'retractar') {
            $obs = $request->input('observaciones') ?: 'Auditoría de sellos retirada por la UPS. Expediente devuelto a fase de aval de carrera.';

            $certificado->update([
                'estado_revision' => 'aval_carrera',
                'observaciones' => $obs,
                'fecha_dictamen' => now(),
            ]);

            $certificado->load('proyectos');

            \App\Models\Auditoria::registrar([
                'modulo' => 'certificados',
                'id_entidad' => $certificado->id_documento,
                'tipo_entidad' => 'Certificado',
                'accion' => 'retractar_auditoria_ups',
                'titulo' => "Auditoría Retractada UPS: '{$certificado->nombre_documento}'",
                'detalles' => $obs,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => 'aval_carrera',
            ]);

            foreach ($certificado->proyectos as $proy) {
                $proy->actualizarEstadoAutomatico();
            }

            return back()->with(
                'success',
                "Se ha retirado la auditoría de sellos para '{$certificado->nombre_documento}'. El expediente regresa a Aval de Carrera."
            );
        }

        $obs = $request->input('observaciones') ?: 'Auditoría visual completada con éxito. Sellos institucionales de facultad y firmas en tinta azul verificadas conforme a la normativa.';

        $certificado->update([
            'estado_revision' => 'auditado_ups',
            'fecha_dictamen' => now(),
            'observaciones' => $obs,
        ]);

        // Registrar auditoría permanente (COO-HU-11)
        \App\Models\Auditoria::registrar([
            'modulo' => 'certificados',
            'id_entidad' => $certificado->id_documento,
            'tipo_entidad' => 'Certificado',
            'accion' => 'auditoria_ups',
            'titulo' => "Auditoría de Sellos y Firmas UPS: '{$certificado->nombre_documento}'",
            'detalles' => $obs,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => 'auditado_ups',
        ]);

        return back()->with(
            'success',
            "Auditoría visual completada para '{$certificado->nombre_documento}'. Sellos y firmas en tinta azul verificadas satisfactoriamente (RF-UPS-07)."
        );
    }

    /**
     * Emisión oficial de certificado con número de folio único por la UPS (HU-33, HU-34, RF-UPS-09).
     */
    public function emitirCertificado(Request $request, Documento $certificado): RedirectResponse
    {
        $estadoAnterior = $certificado->estado_revision;
        $num = str_pad((string) $certificado->id_documento, 4, '0', STR_PAD_LEFT);
        $folio = "UES-UPS-2026-{$num}";

        $certificado->update([
            'estado_revision' => 'certificado_emitido',
            'folio' => $folio,
            'fecha_dictamen' => now(),
            'observaciones' => 'Certificación oficial de servicio social emitida y registrada en el libro de folios de la UPS.',
        ]);

        // Registrar auditoría permanente (COO-HU-11)
        \App\Models\Auditoria::registrar([
            'modulo' => 'certificados',
            'id_entidad' => $certificado->id_documento,
            'tipo_entidad' => 'Certificado',
            'accion' => 'emision_certificado',
            'titulo' => "Certificado Oficial Emitido (Folio #{$folio}): '{$certificado->nombre_documento}'",
            'detalles' => "Emisión reglamentaria de certificado con Folio #{$folio} por la Unidad de Proyección Social.",
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => 'certificado_emitido',
            'metadatos' => ['folio' => $folio],
        ]);

        return back()->with(
            'success',
            "Certificado oficial emitido exitosamente con Folio #{$folio} para '{$certificado->nombre_documento}' (HU-33)."
        );
    }

    /**
     * Elimina el certificado de la base de datos previa confirmación.
     */
    public function destroy(Documento $certificado): RedirectResponse
    {
        $nombre = $certificado->nombre_documento;

        $certificado->proyectos()->detach();
        $certificado->delete();

        return redirect()->route('certificados.index')->with(
            'success',
            "Certificado '{$nombre}' eliminado exitosamente de la base de datos."
        );
    }

    /**
     * Envía por correo electrónico el certificado/documento seleccionado y los adjuntos subidos
     * utilizando la cuenta de Gmail configurada y autenticada con clave encriptada (AES-256).
     */
    public function enviarCorreo(Request $request, Documento $certificado): RedirectResponse
    {
        $request->validate([
            'destinatarios' => ['required', 'string'],
            'asunto' => ['required', 'string', 'max:255'],
            'mensaje' => ['nullable', 'string', 'max:5000'],
            'adjuntos' => ['nullable', 'array'],
            'adjuntos.*' => ['file', 'max:15360'], // Máx 15MB por archivo adjunto
        ], [
            'destinatarios.required' => 'Debes especificar al menos un correo destinatario.',
            'asunto.required' => 'El asunto del correo es obligatorio.',
            'adjuntos.*.max' => 'Cada archivo adjunto no debe superar los 15 MB.',
        ]);

        // Procesar y validar lista de destinatarios (separados por coma, punto y coma o saltos)
        $rawDestinatarios = preg_split('/[\r\n,;]+/', (string) $request->input('destinatarios'));
        $destinatariosValidos = [];

        foreach ($rawDestinatarios as $dest) {
            $limpio = trim((string) $dest);
            if (filter_var($limpio, FILTER_VALIDATE_EMAIL)) {
                $destinatariosValidos[] = $limpio;
            }
        }

        $destinatariosValidos = array_values(array_unique($destinatariosValidos));

        if (empty($destinatariosValidos)) {
            return redirect()->back()->withErrors([
                'destinatarios' => 'No se encontraron direcciones de correo electrónico válidas en el campo de destinatarios.',
            ]);
        }

        /** @var Usuario $currentUser */
        $currentUser = Auth::user();

        // Obtener configuración personal de Gmail activa del usuario autenticado
        $config = ConfiguracionCorreo::where('id_usuario', $currentUser->id_usuario)
            ->where('activo', true)
            ->first();

        if (! $config || empty($config->password)) {
            return redirect()->back()->withErrors([
                'correo_error' => 'No has configurado tu cuenta personal de Gmail en el sistema aún. Haz clic en "Configurar Gmail" para ingresar tus credenciales.',
            ]);
        }

        try {
            // Configurar el transporte SMTP dinámico con las credenciales desencriptadas en memoria
            config([
                'mail.mailers.gmail_smtp' => [
                    'transport' => 'smtp',
                    'host' => $config->smtp_host ?: 'smtp.gmail.com',
                    'port' => (int) ($config->smtp_port ?: 587),
                    'encryption' => $config->smtp_encryption ?: 'tls',
                    'username' => $config->remitente_email,
                    'password' => $config->password,
                    'timeout' => 30,
                ],
                'mail.from.address' => $config->remitente_email,
                'mail.from.name' => $config->remitente_nombre ?: 'Sistema de Proyección Social - UES',
            ]);

            $asunto = trim($request->input('asunto'));
            $mensajeExtra = trim((string) $request->input('mensaje'));
            $fechaEnvio = now()->format('d/m/Y H:i');

            // Cargar proyectos vinculados al documento
            $certificado->load('proyectos');
            $proyectoVinculado = $certificado->proyectos->first();
            $proyectoNombre = $proyectoVinculado ? $proyectoVinculado->nombre_proyecto : 'Sin proyecto vinculado';

            $tiposLegibles = [
                'solicitud' => 'Solicitud de Proyecto',
                'inscripcion' => 'Ficha de Inscripción',
                'anteproyecto' => 'Anteproyecto Aprobado',
                'mitad_proyecto' => 'Informe Mitad de Proyecto',
                'memoria' => 'Memoria y Certificación Final',
                'otro' => 'Documento General',
            ];
            $tipoNombre = $tiposLegibles[$certificado->tipo] ?? ucfirst((string) $certificado->tipo);

            // Preparar archivos adjuntos
            $adjuntosParaEnvio = [];
            $archivoPrincipalAdjunto = false;

            // 1. Archivo físico del documento en el servidor si ya existe
            $nombreArchivoBase = basename((string) $certificado->url_documento);
            $posiblesRutas = [
                storage_path('app/public/documentos/' . $nombreArchivoBase),
                public_path('storage/documentos/' . $nombreArchivoBase),
                storage_path('app/' . $nombreArchivoBase),
            ];

            foreach ($posiblesRutas as $ruta) {
                if (! empty($nombreArchivoBase) && file_exists($ruta) && is_file($ruta)) {
                    $extensionRuta = pathinfo($ruta, PATHINFO_EXTENSION) ?: 'pdf';
                    $adjuntosParaEnvio[] = [
                        'path' => $ruta,
                        'name' => Str::slug($certificado->nombre_documento) . '.' . $extensionRuta,
                        'mime' => mime_content_type($ruta) ?: 'application/pdf',
                    ];
                    $archivoPrincipalAdjunto = true;
                    break;
                }
            }

            // 2. Archivos adjuntos subidos en el formulario (único apartado de subida)
            if ($request->hasFile('adjuntos')) {
                foreach ($request->file('adjuntos') as $index => $uploadedFile) {
                    if ($uploadedFile->isValid()) {
                        // Si el certificado no tenía un archivo físico previo en el servidor, registrar el primero
                        if (! $archivoPrincipalAdjunto && $index === 0) {
                            $ext = $uploadedFile->getClientOriginalExtension() ?: 'pdf';
                            $saveName = time() . '_' . Str::slug(pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $ext;
                            $pathGuardado = $uploadedFile->storeAs('documentos', $saveName, 'public');
                            $certificado->update([
                                'url_documento' => asset('storage/' . $pathGuardado),
                            ]);
                            $archivoPrincipalAdjunto = true;
                        }

                        $adjuntosParaEnvio[] = [
                            'path' => $uploadedFile->getRealPath(),
                            'name' => $uploadedFile->getClientOriginalName(),
                            'mime' => $uploadedFile->getClientMimeType(),
                        ];
                    }
                }
            }

            // Formatear cuerpo HTML del correo
            $mensajeHtml = nl2br(e($mensajeExtra));
            $cuerpoHtml = "
                <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 620px; margin: 0 auto; padding: 28px; border: 1px solid #e5e7eb; border-radius: 20px; background-color: #ffffff; color: #1f2937;'>
                    <!-- Encabezado -->
                    <div style='border-bottom: 3px solid #8B1D2D; padding-bottom: 16px; margin-bottom: 22px; display: flex; align-items: center; justify-content: space-between;'>
                        <div>
                            <span style='font-size: 11px; font-weight: bold; letter-spacing: 0.08em; text-transform: uppercase; color: #8B1D2D;'>Universidad de El Salvador</span>
                            <h2 style='margin: 4px 0 0; color: #111827; font-size: 20px; font-weight: 800;'>Sistema de Proyección Social (SIGPS)</h2>
                        </div>
                    </div>

                    <!-- Introducción -->
                    <p style='font-size: 14px; line-height: 1.6; color: #374151; margin-bottom: 18px;'>
                        Estimado(a), a través del presente correo se le hace entrega de la documentación oficial registrada en la Unidad de Proyección Social:
                    </p>

                    <!-- Ficha del Documento -->
                    <div style='background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px; margin-bottom: 22px;'>
                        <table style='width: 100%; border-collapse: collapse; font-size: 13px;'>
                            <tr>
                                <td style='padding: 6px 0; color: #6b7280; width: 140px;'><strong>Documento:</strong></td>
                                <td style='padding: 6px 0; color: #111827; font-weight: 600;'>{$certificado->nombre_documento}</td>
                            </tr>
                            <tr>
                                <td style='padding: 6px 0; color: #6b7280;'><strong>Código / ID:</strong></td>
                                <td style='padding: 6px 0; color: #111827;'>DOC-" . str_pad((string) $certificado->id_documento, 3, '0', STR_PAD_LEFT) . "</td>
                            </tr>
                            <tr>
                                <td style='padding: 6px 0; color: #6b7280;'><strong>Tipo:</strong></td>
                                <td style='padding: 6px 0; color: #8B1D2D; font-weight: 600;'>{$tipoNombre}</td>
                            </tr>
                            <tr>
                                <td style='padding: 6px 0; color: #6b7280;'><strong>Proyecto:</strong></td>
                                <td style='padding: 6px 0; color: #374151;'>{$proyectoNombre}</td>
                            </tr>
                            " . ($certificado->folio ? "
                            <tr>
                                <td style='padding: 6px 0; color: #6b7280;'><strong>Folio Oficial:</strong></td>
                                <td style='padding: 6px 0; color: #047857; font-weight: 700;'>#{$certificado->folio}</td>
                            </tr>" : "") . "
                        </table>
                    </div>

                    <!-- Mensaje Extra (si el usuario escribió alguno) -->
                    " . (! empty($mensajeExtra) ? "
                    <div style='margin-bottom: 22px;'>
                        <h4 style='font-size: 13px; font-weight: 700; color: #374151; margin: 0 0 8px 0; text-transform: uppercase; letter-spacing: 0.05em;'>Mensaje del remitente:</h4>
                        <div style='background-color: #fef2f2; border-left: 4px solid #8B1D2D; padding: 14px 16px; border-radius: 0 10px 10px 0; font-size: 13px; line-height: 1.6; color: #1f2937;'>
                            {$mensajeHtml}
                        </div>
                    </div>" : "") . "

                    <!-- Adjuntos adjuntos -->
                    <div style='background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 12px 16px; margin-bottom: 24px; font-size: 12px; color: #166534;'>
                        <strong>Archivos adjuntos en este correo:</strong> " . count($adjuntosParaEnvio) . " archivo(s).
                        " . ($archivoPrincipalAdjunto ? " Incluye el archivo oficial del documento adjunto." : "") . "
                    </div>

                    <!-- Pie de página institucional -->
                    <div style='border-top: 1px solid #e5e7eb; padding-top: 16px; font-size: 11px; color: #9ca3af; line-height: 1.5;'>
                        <p style='margin: 0;'>Enviado el {$fechaEnvio} por {$currentUser->nombre_completo} desde el Portal SIGPS.</p>
                        <p style='margin: 4px 0 0;'>Remitente autenticado: {$config->remitente_email} &bull; Universidad de El Salvador.</p>
                    </div>
                </div>
            ";

            Mail::mailer('gmail_smtp')->send([], [], function ($message) use ($destinatariosValidos, $asunto, $cuerpoHtml, $adjuntosParaEnvio) {
                $message->to($destinatariosValidos)
                    ->subject($asunto)
                    ->html($cuerpoHtml);

                foreach ($adjuntosParaEnvio as $adj) {
                    $message->attach($adj['path'], [
                        'as' => $adj['name'],
                        'mime' => $adj['mime'] ?? null,
                    ]);
                }
            });

            // Registrar en auditoría
            Auditoria::registrar([
                'modulo' => 'certificados',
                'id_entidad' => $certificado->id_documento,
                'tipo_entidad' => 'Documento',
                'accion' => 'envio_correo_documento',
                'titulo' => "Documento enviado por correo a: " . implode(', ', $destinatariosValidos),
                'detalles' => "Se despachó el documento '{$certificado->nombre_documento}' con " . count($adjuntosParaEnvio) . " archivo(s) adjunto(s). Asunto: {$asunto}.",
                'metadatos' => [
                    'destinatarios' => $destinatariosValidos,
                    'asunto' => $asunto,
                    'adjuntos_count' => count($adjuntosParaEnvio),
                    'remitente_gmail' => $config->remitente_email,
                ],
            ]);

            return redirect()->back()->with(
                'success',
                "Correo enviado exitosamente con Gmail a " . count($destinatariosValidos) . " destinatario(s): " . implode(', ', $destinatariosValidos) . " con " . count($adjuntosParaEnvio) . " archivo(s) adjunto(s)."
            );
        } catch (Throwable $e) {
            Auditoria::registrar([
                'modulo' => 'certificados',
                'id_entidad' => $certificado->id_documento,
                'tipo_entidad' => 'Documento',
                'accion' => 'error_envio_correo',
                'titulo' => "Fallo al enviar documento por correo",
                'detalles' => "Error al enviar documento a " . implode(', ', $destinatariosValidos) . ": " . $e->getMessage(),
            ]);

            return redirect()->back()->withErrors([
                'correo_error' => 'Error al despachar correo con Gmail: ' . $e->getMessage() . '. Verifica que tus credenciales de aplicación de Google sigan siendo válidas.',
            ]);
        }
    }
}
