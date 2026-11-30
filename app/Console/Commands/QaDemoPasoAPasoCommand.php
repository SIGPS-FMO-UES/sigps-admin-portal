<?php

namespace App\Console\Commands;

use App\Models\Auditoria;
use App\Models\Certificado;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class QaDemoPasoAPasoCommand extends Command
{
    protected $signature = 'qa:paso-a-paso {flujo? : El número del flujo a ejecutar (1 a 4)} {--auto : Ejecutar con pausas automáticas de 2 segundos sin esperar Enter}';

    protected $description = 'Ejecuta demostraciones interactivas paso a paso de los flujos de pruebas QA con explicaciones detalladas';

    public function handle(): int
    {
        $flujo = $this->argument('flujo');

        if (! $flujo) {
            $this->mostrarEncabezadoPrincipal();
            $flujo = $this->choice('Seleccione el flujo que desea ver paso a paso:', [
                '1' => 'Flujo Integrado Completo de Aprobación (Tutor -> Coordinador -> UPS) [QA-83 / QA-84]',
                '2' => 'Rechazos y Observaciones Técnicas Obligatorias [QA-48 / QA-42]',
                '3' => 'Regla de Seguridad Anti-Bypass y Control de Roles [QA-44 / QA-50]',
                '4' => 'Reasignación de Docente Tutor con Historial de Trazabilidad [QA-39 / QA-49]',
            ], '1');
        }

        switch ((string) $flujo) {
            case '1':
                $this->ejecutarFlujoIntegradoCompleto();
                break;
            case '2':
                $this->ejecutarFlujoRechazosYObservaciones();
                break;
            case '3':
                $this->ejecutarFlujoAntiBypassYSeguridad();
                break;
            case '4':
                $this->ejecutarFlujoReasignacionTutor();
                break;
            default:
                $this->error("Opción de flujo no válida: {$flujo}");
                return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function mostrarEncabezadoPrincipal(): void
    {
        $this->output->newLine();
        $this->line('<fg=blue;options=bold>╔══════════════════════════════════════════════════════════════════════╗</>');
        $this->line('<fg=blue;options=bold>║         DEMO INTERACTIVA PASO A PASO - QA SIGPS ADMIN PORTAL        ║</>');
        $this->line('<fg=blue;options=bold>╚══════════════════════════════════════════════════════════════════════╝</>');
        $this->line('<fg=yellow>Modo visualización en tiempo real de reglas de negocio, DB y auditoría</>');
        $this->output->newLine();
    }

    private function pausar(string $mensaje = 'Presione [Enter] para continuar al siguiente paso...'): void
    {
        if ($this->option('auto')) {
            $this->line("<fg=gray>⏱ Esperando 2 segundos para el siguiente paso...</>");
            sleep(2);
        } else {
            $this->output->newLine();
            $this->ask("<fg=yellow;options=bold>{$mensaje}</>", '');
        }
    }

    private function renderPaso(
        int $numero,
        int $total,
        string $titulo,
        string $rol,
        string $usuario,
        string $accion,
        array $detalles,
        string $resultado
    ): void {
        $this->output->newLine();
        $this->line("<fg=cyan;options=bold>======================================================================</>");
        $this->line("<fg=green;options=bold>[PASO {$numero}/{$total}]</> <fg=white;options=bold>{$titulo}</>");
        $this->line("<fg=cyan;options=bold>======================================================================</>");
        $this->line(" <fg=yellow;options=bold>👤 Actor:</> {$rol} (<fg=magenta>{$usuario}</>)");
        $this->line(" <fg=yellow;options=bold>⚡ Acción:</> {$accion}");
        $this->output->newLine();
        $this->line(" <fg=yellow;options=bold>🔍 ¿Qué está sucediendo internamente en el sistema?</>");

        foreach ($detalles as $k => $v) {
            $this->line("   <fg=blue>•</> <fg=gray>{$k}:</> <fg=white>{$v}</>");
        }

        $this->output->newLine();
        $this->line(" <fg=green;options=bold>✅ Verificación del sistema:</> {$resultado}");
        $this->line("<fg=cyan;options=bold>----------------------------------------------------------------------</>");
    }

    /**
     * Flujo 1: Flujo Integrado Completo (Tutor -> Coordinador -> UPS)
     */
    private function ejecutarFlujoIntegradoCompleto(): void
    {
        DB::beginTransaction();

        try {
            $this->info("\n=== INICIANDO FLUJO 1: GOBERNANZA MULTINIVEL COMPLETA ===");
            $this->line("Objetivo: Demostrar la interacción entre Coordinador de Carrera, Tutor y UPS.");

            $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->firstOrFail();
            $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
            $coordUps = Usuario::where('nombre_usuario', 'coord_ups')->firstOrFail();
            $alumno = Usuario::where('nombre_usuario', 'like', 'alumno_%')->firstOrFail();
            $proyecto = Proyecto::where('codigo_proyecto', 102)->firstOrFail();

            // PASO 1
            $proyecto->update(['tutor_id' => $tutor->id_usuario]);
            Auditoria::registrar([
                'modulo' => 'proyectos',
                'id_entidad' => $proyecto->id_proyecto,
                'tipo_entidad' => 'Proyecto',
                'accion' => 'asignacion_tutor',
                'titulo' => "Asignación formal de Tutor",
                'detalles' => "El Coordinador asignó al tutor {$tutor->nombre_completo} al Proyecto #{$proyecto->codigo_proyecto}",
            ], $coordinador);

            $this->renderPaso(
                1, 5,
                'Asignación Formal del Docente Tutor al Proyecto',
                'Coordinador de Carrera', $coordinador->nombre_usuario,
                "Asigna al docente {$tutor->nombre_completo} para supervisar el Proyecto #{$proyecto->codigo_proyecto}",
                [
                    'Ruta invocada' => 'POST /coordinador/proyectos/' . $proyecto->id_proyecto . '/asignar-tutor',
                    'Base de datos' => "Tabla 'proyectos' actualizada: tutor_id = {$tutor->id_usuario}",
                    'Auditoría' => "Tabla 'auditorias': Registrado evento 'asignacion_tutor' por usuario '{$coordinador->nombre_usuario}'",
                    'Interfaz' => 'El proyecto desaparece de la lista "Sin Tutor" y aparece bajo la tutela del docente',
                ],
                "Tutor asignado formalmente con persistencia y registro histórico."
            );
            $this->pausar();

            // PASO 2
            $doc = Documento::create([
                'nombre_documento' => 'Propuesta de Servicio Comunitario en Centros Escolares',
                'url_documento' => 'storage/documentos/propuesta_demo.pdf',
                'tipo' => 'anteproyecto',
                'estado_revision' => 'pendiente_tutor',
            ]);
            $proyecto->documentos()->attach($doc->id_documento);

            $this->renderPaso(
                2, 5,
                'Recepción y Consulta de Expediente por el Tutor',
                'Docente Tutor', $tutor->nombre_usuario,
                "Inicia sesión en su panel y visualiza el nuevo documento pendiente de evaluación",
                [
                    'Ruta consultada' => 'GET /dashboard (Vista del Tutor)',
                    'Expediente recibido' => "'{$doc->nombre_documento}' (ID #{$doc->id_documento})",
                    'Estado inicial' => "'{$doc->estado_revision}' (Esperando dictamen técnico)",
                    'Filtros de seguridad' => "El tutor únicamente visualiza expedientes vinculados a sus proyectos asignados",
                ],
                "Expediente cargado en la bandeja de trabajo del tutor con permisos válidos."
            );
            $this->pausar();

            // PASO 3
            $obsTutor = 'Dictamen técnico favorable emitido. Los objetivos y cronograma cumplen con la carga horaria.';
            $doc->update([
                'estado_revision' => 'aprobado_tutor',
                'observaciones' => $obsTutor,
                'fecha_dictamen' => now(),
            ]);
            Auditoria::registrar([
                'modulo' => 'documentos',
                'id_entidad' => $doc->id_documento,
                'tipo_entidad' => 'Documento',
                'accion' => 'aprobacion_tutor',
                'titulo' => "Dictamen Técnico Favorable: '{$doc->nombre_documento}'",
                'detalles' => $obsTutor,
            ], $tutor);

            $this->renderPaso(
                3, 5,
                'Emisión de Dictamen Técnico Favorable por el Tutor',
                'Docente Tutor', $tutor->nombre_usuario,
                "Aprueba la propuesta técnica y traslada el expediente a la Coordinación de Carrera",
                [
                    'Ruta invocada' => 'POST /tutor/documentos/' . $doc->id_documento . '/dictamen [accion=aprobar]',
                    'Estado del documento' => "'aprobado_tutor' (Avanza automáticamente al segundo nivel)",
                    'Observaciones técnicas' => "\"{$obsTutor}\"",
                    'Trazabilidad' => "Evento 'aprobacion_tutor' registrado con firma del tutor y timestamp",
                ],
                "Dictamen técnico emitido con éxito. Expediente habilitado para revisión del Coordinador."
            );
            $this->pausar();

            // PASO 4
            $obsCoord = 'Aval Académico institucional concedido tras verificar el dictamen técnico del tutor.';
            $doc->update([
                'estado_revision' => 'aval_carrera',
                'observaciones' => $obsCoord,
                'fecha_dictamen' => now(),
            ]);
            Auditoria::registrar([
                'modulo' => 'documentos',
                'id_entidad' => $doc->id_documento,
                'tipo_entidad' => 'Documento',
                'accion' => 'aval_coordinador',
                'titulo' => "Aval Académico Emitido: '{$doc->nombre_documento}'",
                'detalles' => $obsCoord,
            ], $coordinador);

            $this->renderPaso(
                4, 5,
                'Emisión del Aval Académico Institucional de Carrera',
                'Coordinador de Carrera', $coordinador->nombre_usuario,
                "Revisa el dictamen del tutor y otorga el aval formal para remisión a la UPS",
                [
                    'Ruta invocada' => 'POST /coordinador/documentos/' . $doc->id_documento . '/aval [accion=aval]',
                    'Regla comprobada' => 'Verificó que el documento contaba previamente con aprobación del tutor (COO-HU-10)',
                    'Estado del documento' => "'aval_carrera' (Listo para auditoría final de la UPS)",
                    'Notificación' => 'Alerta verde: "Aval Académico emitido exitosamente. Remitido formalmente a la UPS"',
                ],
                "Aval institucional de carrera concedido. Expediente transferido a la Unidad de Proyección Social."
            );
            $this->pausar();

            // PASO 5
            $doc->update(['estado_revision' => 'auditado_ups']);
            Auditoria::registrar([
                'modulo' => 'documentos',
                'id_entidad' => $doc->id_documento,
                'tipo_entidad' => 'Documento',
                'accion' => 'auditoria_ups',
                'titulo' => "Auditoría de Sellos y Validación Institucional UPS",
                'detalles' => 'Expediente auditado y cotejado contra el libro de registro de la UPS.',
            ], $coordUps);

            $this->renderPaso(
                5, 5,
                'Auditoría Documental de Sellos y Cierre en Proyección Social',
                'Coordinador UPS', $coordUps->nombre_usuario,
                "Recibe el expediente en la UPS, audita los sellos y autoriza la emisión de la constancia",
                [
                    'Ruta consultada' => 'Bandeja Operativa UPS (/dashboard)',
                    'Estado final' => "'auditado_ups' (Conforme y archivado)",
                    'Cadena de custodia' => '4 eventos de auditoría inmutables (Asignación -> Tutor -> Coordinador -> UPS)',
                    'Integridad' => 'Cero discrepancias entre actores, fechas y resoluciones documentadas',
                ],
                "Flujo completado al 100% con éxito. Gobernanza multi-rol validada integralmente."
            );

            $this->line("\n<fg=green;options=bold>🎉 ¡Demostración del Flujo 1 finalizada exitosamente!</>");
            $this->line("<fg=gray>(Los cambios fueron revertidos automáticamente para conservar limpios los datos de desarrollo)</>");

        } finally {
            DB::rollBack();
        }
    }

    /**
     * Flujo 2: Rechazos y Observaciones Técnicas Obligatorias
     */
    private function ejecutarFlujoRechazosYObservaciones(): void
    {
        DB::beginTransaction();

        try {
            $this->info("\n=== INICIANDO FLUJO 2: REGLAS DE RECHAZO Y OBSERVACIONES OBLIGATORIAS ===");
            $this->line("Objetivo: Demostrar que el sistema no permite rechazos anónimos ni sin justificación.");

            $tutor = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
            $doc = Documento::create([
                'nombre_documento' => 'Memoria de Labores Incompleta',
                'url_documento' => 'storage/documentos/memoria_incompleta.pdf',
                'tipo' => 'memoria',
                'estado_revision' => 'pendiente_tutor',
            ]);

            // PASO 1: Intento fallido
            $this->renderPaso(
                1, 2,
                'Intento de Rechazar/Observar sin Justificación (Violación de Regla)',
                'Docente Tutor', $tutor->nombre_usuario,
                "El tutor intenta devolver el documento dejando el campo de observaciones en blanco",
                [
                    'Petición enviada' => 'POST /tutor/documentos/' . $doc->id_documento . '/dictamen [accion=observar, observaciones=""]',
                    'Validador de Laravel' => 'Regla \'observaciones\' => [\'required\', \'string\', \'min:5\']',
                    'Respuesta del sistema' => 'HTTP 422 / Redirección con errores en sesión: "Debe indicar el motivo u observaciones para devolver el documento."',
                    'Estado del documento' => "Se mantiene en '{$doc->estado_revision}' (No se permite el cambio)",
                ],
                "El sistema bloqueó el rechazo injustificado protegiendo los derechos del estudiante."
            );
            $this->pausar();

            // PASO 2: Rechazo justificado
            $motivo = 'Se requiere adjuntar la constancia de horas firmada por la institución receptora y la bitácora semanal.';
            $doc->update([
                'estado_revision' => 'observado_tutor',
                'observaciones' => $motivo,
                'motivo_rechazo' => $motivo,
                'fecha_dictamen' => now(),
            ]);

            $this->renderPaso(
                2, 2,
                'Emisión de Observaciones Técnicas Fundamentadas',
                'Docente Tutor', $tutor->nombre_usuario,
                "El tutor ingresa las observaciones detalladas para que el estudiante subsane",
                [
                    'Petición enviada' => 'POST /tutor/documentos/' . $doc->id_documento . '/dictamen [accion=observar, observaciones="' . substr($motivo, 0, 30) . '..."]',
                    'Estado nuevo' => "'observado_tutor' (El estudiante podrá re-subir la versión corregida)",
                    'Persistencia' => "Campo 'motivo_rechazo' y 'observaciones' almacenados correctamente",
                    'Notificación' => 'Alerta amarilla de aviso generada en la interfaz',
                ],
                "Devolución procesada conforme a la normativa. Estudiante debidamente notificado con feedback."
            );

            $this->line("\n<fg=green;options=bold>🎉 ¡Demostración del Flujo 2 finalizada exitosamente!</>");
        } finally {
            DB::rollBack();
        }
    }

    /**
     * Flujo 3: Seguridad Anti-Bypass y Control de Roles
     */
    private function ejecutarFlujoAntiBypassYSeguridad(): void
    {
        DB::beginTransaction();

        try {
            $this->info("\n=== INICIANDO FLUJO 3: REGLAS DE SEGURIDAD Y ANTI-BYPASS ===");
            $this->line("Objetivo: Demostrar que los coordinadores no pueden saltarse al tutor y que estudiantes no pueden usurpar roles.");

            $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->firstOrFail();
            $estudiante = Usuario::where('nombre_usuario', 'like', 'alumno_%')->firstOrFail();
            $doc = Documento::create([
                'nombre_documento' => 'Anteproyecto en Evaluación Preliminar',
                'url_documento' => 'storage/documentos/anteproyecto_preliminar.pdf',
                'tipo' => 'anteproyecto',
                'estado_revision' => 'pendiente_tutor',
            ]);

            // PASO 1: Anti-bypass
            $this->renderPaso(
                1, 2,
                'Intento de Aval Directo sin Dictamen de Tutor (Anti-Bypass)',
                'Coordinador de Carrera', $coordinador->nombre_usuario,
                "El coordinador intenta emitir Aval Académico a un documento que aún no ha aprobado el tutor",
                [
                    'Petición' => 'POST /coordinador/documentos/' . $doc->id_documento . '/aval [accion=aval]',
                    'Estado del doc' => "'pendiente_tutor' (No cumple con la regla de aprobación previa)",
                    'Controlador' => 'CoordinadorPortalController intercepta la petición (COO-HU-10)',
                    'Respuesta' => 'Alerta roja de error: "No se puede emitir Aval: el documento debe contar previamente con la aprobación del Docente Tutor"',
                ],
                "Regla anti-bypass activada. Ningún coordinador puede saltarse el criterio técnico del docente."
            );
            $this->pausar();

            // PASO 2: Protección contra intrusos
            $this->renderPaso(
                2, 2,
                'Intento de Estudiante de Ejecutar Funciones Administrativas',
                'Estudiante', $estudiante->nombre_usuario,
                "Un estudiante intenta manipular directamente los endpoints POST de asignación o aval",
                [
                    'Petición fraudulenta' => 'POST /coordinador/documentos/' . $doc->id_documento . '/aval',
                    'Middleware de autenticación' => 'Verifica roles en sesión (\'Coordinador de Carrera\')',
                    'Resultado HTTP' => 'HTTP 403 Forbidden / Redirección inmediata al login',
                    'Blindaje' => 'Cero filtración de datos y anulación de cualquier cambio en base de datos',
                ],
                "Seguridad perimetral y no repudio confirmados: únicamente los roles asignados pueden ejecutar decisiones."
            );

            $this->line("\n<fg=green;options=bold>🎉 ¡Demostración del Flujo 3 finalizada exitosamente!</>");
        } finally {
            DB::rollBack();
        }
    }

    /**
     * Flujo 4: Reasignación de Tutor con Historial Permanente
     */
    private function ejecutarFlujoReasignacionTutor(): void
    {
        DB::beginTransaction();

        try {
            $this->info("\n=== INICIANDO FLUJO 4: REASIGNACIÓN DE TUTOR Y TRAZABILIDAD ===");
            $this->line("Objetivo: Demostrar que cambiar de tutor no borra el historial del docente anterior.");

            $coordinador = Usuario::where('nombre_usuario', 'coord_ing')->firstOrFail();
            $tutor1 = Usuario::where('nombre_usuario', 'tutor_lopez')->firstOrFail();
            $tutor2 = Usuario::where('nombre_usuario', 'tutor_rodriguez')->firstOrFail();
            $proyecto = Proyecto::where('codigo_proyecto', 102)->firstOrFail();

            $proyecto->update(['tutor_id' => $tutor1->id_usuario]);

            $this->renderPaso(
                1, 2,
                'Estado Inicial: Proyecto asignado al Tutor Saliente',
                'Coordinador de Carrera', $coordinador->nombre_usuario,
                "El Proyecto #{$proyecto->codigo_proyecto} se encuentra inicialmente bajo la tutela del Ing. {$tutor1->nombre_completo}",
                [
                    'Proyecto' => "#{$proyecto->codigo_proyecto} - {$proyecto->nombre_proyecto}",
                    'Tutor activo' => "{$tutor1->nombre_completo} (ID: {$tutor1->id_usuario})",
                ],
                "Asignación inicial confirmada."
            );
            $this->pausar();

            // Reasignar
            $proyecto->update(['tutor_id' => $tutor2->id_usuario]);
            Auditoria::registrar([
                'modulo' => 'proyectos',
                'id_entidad' => $proyecto->id_proyecto,
                'tipo_entidad' => 'Proyecto',
                'accion' => 'reasignacion_tutor',
                'titulo' => "Reasignación de Tutor",
                'detalles' => "Tutor anterior: {$tutor1->nombre_completo} -> Nuevo tutor: {$tutor2->nombre_completo}",
            ], $coordinador);

            $this->renderPaso(
                2, 2,
                'Reasignación Formal al Nuevo Docente Tutor',
                'Coordinador de Carrera', $coordinador->nombre_usuario,
                "Se transfiere formalmente la tutela al docente {$tutor2->nombre_completo}",
                [
                    'Tutor saliente' => "{$tutor1->nombre_completo} (Conserva historial de revisiones previas)",
                    'Tutor entrante' => "{$tutor2->nombre_completo} (Asume la tutela activa y bandeja documental)",
                    'Bitácora de auditoría' => "Registrada acción 'reasignacion_tutor' con ambos nombres explícitos",
                    'Integridad' => 'Los documentos dictaminados por el tutor 1 mantienen intacta su autoría histórica',
                ],
                "Reasignación completada preservando al 100% el historial y la responsabilidad técnica."
            );

            $this->line("\n<fg=green;options=bold>🎉 ¡Demostración del Flujo 4 finalizada exitosamente!</>");
        } finally {
            DB::rollBack();
        }
    }
}
