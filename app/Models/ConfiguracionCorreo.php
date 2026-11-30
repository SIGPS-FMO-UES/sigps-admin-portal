<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfiguracionCorreo extends Model
{
    use HasFactory;

    protected $table = 'configuraciones_correo';

    protected $fillable = [
        'id_usuario',
        'remitente_email',
        'remitente_nombre',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'password',
        'activo',
    ];

    /**
     * Casts de atributos.
     * 
     * Laravel encripta automáticamente el campo 'password' con AES-256-CBC
     * al guardarlo y lo desencripta al accederlo en memoria.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_usuario' => 'integer',
            'password' => 'encrypted',
            'activo' => 'boolean',
            'smtp_port' => 'integer',
        ];
    }

    /**
     * Usuario propietario de la configuración de correo.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
