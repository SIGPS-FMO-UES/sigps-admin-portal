<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\ConfiguracionCorreo;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ConfiguracionCorreoController extends Controller
{
    /**
     * Guarda o actualiza las credenciales de correo (Gmail SMTP con cifrado AES-256)
     * de forma personal para el perfil del usuario autenticado.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var Usuario $currentUser */
        $currentUser = Auth::user();

        $configActual = ConfiguracionCorreo::where('id_usuario', $currentUser->id_usuario)
            ->where('activo', true)
            ->first();

        $rules = [
            'remitente_email' => ['required', 'email', 'max:255'],
            'remitente_nombre' => ['required', 'string', 'max:255'],
            'password' => [$configActual ? 'nullable' : 'required', 'string', 'min:8'],
        ];

        $validated = $request->validate($rules, [
            'remitente_email.required' => 'El correo electrónico remitente de Gmail es obligatorio.',
            'remitente_email.email' => 'El correo electrónico debe tener un formato válido.',
            'remitente_nombre.required' => 'El nombre del remitente es obligatorio.',
            'password.required' => 'La contraseña de aplicación de Google es obligatoria.',
            'password.min' => 'La contraseña de aplicación debe tener al menos 8 caracteres (habitualmente 16 letras).',
        ]);

        $data = [
            'id_usuario' => $currentUser->id_usuario,
            'remitente_email' => trim($validated['remitente_email']),
            'remitente_nombre' => trim($validated['remitente_nombre']),
            'smtp_host' => 'smtp.gmail.com',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'activo' => true,
        ];

        // Limpiar espacios si el usuario pega la clave con formato "xxxx xxxx xxxx xxxx"
        if (! empty($validated['password'])) {
            $data['password'] = str_replace(' ', '', trim($validated['password']));
        }

        if ($configActual) {
            $configActual->update($data);
            $config = $configActual;
        } else {
            $config = ConfiguracionCorreo::create($data);
        }

        Auditoria::registrar([
            'modulo' => 'configuracion',
            'id_usuario' => $currentUser->id_usuario,
            'nombre_usuario' => $currentUser->nombre_usuario,
            'nombre_persona' => $currentUser->nombre_completo,
            'accion' => 'actualizacion_correo_smtp_personal',
            'titulo' => 'Credenciales personales de Gmail actualizadas',
            'detalles' => "El usuario {$currentUser->nombre_completo} ({$currentUser->nombre_usuario}) actualizó su configuración de Gmail personal para: {$config->remitente_email}. Clave almacenada con cifrado AES-256.",
        ]);

        return redirect()->back()->with(
            'success',
            "Tu configuración personal de Gmail fue guardada y encriptada exitosamente ({$config->remitente_email})."
        );
    }

    /**
     * Envía un correo de prueba para verificar la conexión SMTP con Gmail del usuario autenticado.
     */
    public function test(Request $request): RedirectResponse
    {
        $request->validate([
            'email_prueba' => ['required', 'email', 'max:255'],
        ], [
            'email_prueba.required' => 'Debes indicar un correo destinatario para la prueba.',
            'email_prueba.email' => 'El correo destinatario no tiene un formato válido.',
        ]);

        /** @var Usuario $currentUser */
        $currentUser = Auth::user();

        $config = ConfiguracionCorreo::where('id_usuario', $currentUser->id_usuario)
            ->where('activo', true)
            ->first();

        if (! $config || empty($config->password)) {
            return redirect()->back()->withErrors([
                'config_correo' => 'No tienes una configuración de Gmail activa guardada en tu perfil. Configúrala primero.',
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
                    'timeout' => 20,
                ],
                'mail.from.address' => $config->remitente_email,
                'mail.from.name' => $config->remitente_nombre ?: config('app.name'),
            ]);

            $destinatario = trim($request->input('email_prueba'));
            $fecha = now()->format('d/m/Y H:i:s');

            $cuerpoHtml = "
                <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 24px; border: 1px solid #e5e7eb; border-radius: 16px; background-color: #ffffff;'>
                    <div style='border-bottom: 2px solid #8B1D2D; padding-bottom: 14px; margin-bottom: 20px;'>
                        <h2 style='color: #8B1D2D; margin: 0; font-size: 20px;'>Sistema de Proyección Social - UES</h2>
                        <span style='color: #6b7280; font-size: 13px;'>Prueba de Conexión de Correo Electrónico</span>
                    </div>
                    <p style='color: #111827; font-size: 15px; line-height: 1.5;'>
                        ¡Hola! Este es un mensaje de prueba enviado exitosamente desde el <strong>Portal Administrativo SIGPS</strong> utilizando tu cuenta de Google/Gmail y tu <strong>Contraseña de Aplicación encriptada</strong>.
                    </p>
                    <div style='background-color: #f3f4f6; padding: 14px 18px; border-radius: 12px; margin: 20px 0; font-size: 13px; color: #374151;'>
                        <p style='margin: 4px 0;'><strong>Remitente autenticado:</strong> {$config->remitente_email}</p>
                        <p style='margin: 4px 0;'><strong>Servidor SMTP:</strong> {$config->smtp_host}:{$config->smtp_port} ({$config->smtp_encryption})</p>
                        <p style='margin: 4px 0;'><strong>Fecha de envío:</strong> {$fecha}</p>
                        <p style='margin: 4px 0;'><strong>Estado:</strong> <span style='color: #059669; font-weight: bold;'>✓ Autenticación y Despacho Correctos</span></p>
                    </div>
                    <p style='color: #6b7280; font-size: 12px; border-top: 1px solid #f3f4f6; pt-4; margin-top: 24px;'>
                        Este correo confirma que el sistema está 100% listo para enviar certificados, memorias y notificaciones a estudiantes y tutores.
                    </p>
                </div>
            ";

            Mail::mailer('gmail_smtp')->send([], [], function ($message) use ($destinatario, $cuerpoHtml) {
                $message->to($destinatario)
                    ->subject('✓ Prueba Exitosa: Conexión Gmail SIGPS - UES')
                    ->html($cuerpoHtml);
            });

            Auditoria::registrar([
                'modulo' => 'configuracion',
                'accion' => 'prueba_correo_exitosa',
                'titulo' => 'Prueba de correo SMTP exitosa',
                'detalles' => "Se envió un correo de prueba satisfactorio a: {$destinatario}.",
            ]);

            return redirect()->back()->with(
                'success',
                "¡Conexión con Gmail verificada! Se envió un correo de prueba a {$destinatario}."
            );
        } catch (Throwable $e) {
            Auditoria::registrar([
                'modulo' => 'configuracion',
                'accion' => 'prueba_correo_fallida',
                'titulo' => 'Error al probar conexión SMTP',
                'detalles' => "Fallo al enviar correo de prueba a {$request->input('email_prueba')}: " . $e->getMessage(),
            ]);

            return redirect()->back()->withErrors([
                'config_correo' => 'Error de autenticación con Gmail: ' . $e->getMessage() . '. Verifica que hayas generado una Contraseña de Aplicación de 16 caracteres en Google (no tu contraseña normal) y que la verificación en 2 pasos esté activa.',
            ]);
        }
    }
}
