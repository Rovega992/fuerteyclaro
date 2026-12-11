<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivacionCuenta extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla asociada
    |--------------------------------------------------------------------------
    */

    protected $table = 'activaciones_cuentas';


    /*
    |--------------------------------------------------------------------------
    | Estados de la activación
    |--------------------------------------------------------------------------
    */

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_ACTIVADA = 'activada';

    public const ESTADO_VENCIDA = 'vencida';

    public const ESTADO_REVOCADA = 'revocada';


    /*
    |--------------------------------------------------------------------------
    | Protección contra asignación masiva
    |--------------------------------------------------------------------------
    |
    | Las activaciones serán creadas y modificadas exclusivamente
    | mediante los servicios correspondientes.
    |
    */

    protected $guarded = ['*'];


    /*
    |--------------------------------------------------------------------------
    | Campos ocultos
    |--------------------------------------------------------------------------
    */

    protected $hidden = [

        'token_hash',
        'ultimo_error_envio',

    ];


    /*
    |--------------------------------------------------------------------------
    | Valores predeterminados
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'estado' => self::ESTADO_PENDIENTE,

        'intentos_envio' => 0,

    ];


    /*
    |--------------------------------------------------------------------------
    | Conversión de tipos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'vence_at' => 'datetime',

            'enviado_at' => 'datetime',

            'activado_at' => 'datetime',

            'revocado_at' => 'datetime',

            'ultimo_intento_envio_at' => 'datetime',

            'intentos_envio' => 'integer',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Inicialización del modelo
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (ActivacionCuenta $activacion) {

            if (blank($activacion->uuid)) {

                $activacion->uuid = (string) Str::uuid();

            }

        });
    }


    /*
    |--------------------------------------------------------------------------
    | Identificador público para las rutas
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }


    /*
    |--------------------------------------------------------------------------
    | Relación con el usuario
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Relación con la orden
    |--------------------------------------------------------------------------
    */

    public function orden(): BelongsTo
    {
        return $this->belongsTo(
            Orden::class,
            'orden_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Verificación de estados
    |--------------------------------------------------------------------------
    */

    public function isPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }


    public function isActivada(): bool
    {
        return $this->estado === self::ESTADO_ACTIVADA;
    }


    public function isRevocada(): bool
    {
        return $this->estado === self::ESTADO_REVOCADA;
    }


    public function isVencida(): bool
    {
        return $this->estado === self::ESTADO_VENCIDA
            || (
                $this->isPendiente()
                && $this->haSuperadoVencimiento()
            );
    }


    public function isFinalizada(): bool
    {
        return $this->isActivada()
            || $this->isRevocada()
            || $this->isVencida();
    }


    /*
    |--------------------------------------------------------------------------
    | Control de vigencia
    |--------------------------------------------------------------------------
    */

    public function haSuperadoVencimiento(): bool
    {
        return $this->vence_at === null
            || $this->vence_at->lessThanOrEqualTo(now());
    }


    public function isVigente(): bool
    {
        return $this->isPendiente()
            && !$this->haSuperadoVencimiento()
            && $this->activado_at === null
            && $this->revocado_at === null;
    }


    /*
    |--------------------------------------------------------------------------
    | Generación de tokens
    |--------------------------------------------------------------------------
    |
    | Se genera un token aleatorio de 256 bits.
    | El token original no se almacena en la base de datos.
    |
    */

    public static function generarToken(): string
    {
        return bin2hex(random_bytes(32));
    }


    public static function generarHashToken(string $token): string
    {
        return hash('sha256', $token);
    }


    /*
    |--------------------------------------------------------------------------
    | Verificación del token
    |--------------------------------------------------------------------------
    */

    public function verificarToken(string $token): bool
    {
        if (!$this->isVigente()) {

            return false;

        }

        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {

            return false;

        }

        if (
            !is_string($this->token_hash)
            || strlen($this->token_hash) !== 64
        ) {

            return false;

        }

        return hash_equals(
            $this->token_hash,
            self::generarHashToken($token)
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Verificación del correo electrónico
    |--------------------------------------------------------------------------
    */

    public function coincideConEmailUsuario(): bool
    {
        $usuario = $this->user;

        if ($usuario === null) {

            return false;

        }

        return mb_strtolower(trim($this->email))
            === mb_strtolower(trim($usuario->email));
    }


    /*
    |--------------------------------------------------------------------------
    | Seguimiento del envío
    |--------------------------------------------------------------------------
    */

    public function tieneEnvioRegistrado(): bool
    {
        return $this->enviado_at !== null;
    }


    public function tieneIntentosEnvio(): bool
    {
        return $this->intentos_envio > 0;
    }


    public function tieneErrorEnvio(): bool
    {
        return filled($this->ultimo_error_envio);
    }


    /*
    |--------------------------------------------------------------------------
    | Filtros de consulta
    |--------------------------------------------------------------------------
    */

    public function scopePendientes(Builder $query): Builder
    {
        return $query->where(
            'estado',
            self::ESTADO_PENDIENTE
        );
    }


    public function scopeActivadas(Builder $query): Builder
    {
        return $query->where(
            'estado',
            self::ESTADO_ACTIVADA
        );
    }


    public function scopeRevocadas(Builder $query): Builder
    {
        return $query->where(
            'estado',
            self::ESTADO_REVOCADA
        );
    }


    public function scopeVencidas(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {

            $query->where(
                'estado',
                self::ESTADO_VENCIDA
            )->orWhere(function (Builder $query) {

                $query->where(
                    'estado',
                    self::ESTADO_PENDIENTE
                )->where(
                    'vence_at',
                    '<=',
                    now()
                );

            });

        });
    }


    public function scopeVigentes(Builder $query): Builder
    {
        return $query
            ->pendientes()
            ->where('vence_at', '>', now())
            ->whereNull('activado_at')
            ->whereNull('revocado_at');
    }


    public function scopePorUsuario(
        Builder $query,
        int $usuarioId
    ): Builder {

        return $query->where(
            'user_id',
            $usuarioId
        );
    }


    public function scopePorOrden(
        Builder $query,
        int $ordenId
    ): Builder {

        return $query->where(
            'orden_id',
            $ordenId
        );
    }


    public function scopeSinEnvio(Builder $query): Builder
    {
        return $query->whereNull('enviado_at');
    }


    public function scopeConErrorEnvio(Builder $query): Builder
    {
        return $query
            ->whereNotNull('ultimo_error_envio')
            ->where('ultimo_error_envio', '!=', '');
    }
}