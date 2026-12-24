<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Orden extends Model
{
    use HasFactory;

    protected $table = 'ordenes';

    /*
    |--------------------------------------------------------------------------
    | ESTADOS DE LA ORDEN
    |--------------------------------------------------------------------------
    */

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_PROCESANDO = 'procesando';

    public const ESTADO_PAGADA = 'pagada';

    public const ESTADO_CANCELADA = 'cancelada';

    public const ESTADO_VENCIDA = 'vencida';

    public const ESTADO_FALLIDA = 'fallida';

    public const ESTADO_REEMBOLSADA = 'reembolsada';

    public const ESTADO_REEMBOLSADA_PARCIALMENTE =
    'reembolsada_parcialmente';

    /*
    |--------------------------------------------------------------------------
    | TIPOS DE PAGO
    |--------------------------------------------------------------------------
    */

    public const PAGO_UNICO = 'unico';

    public const PAGO_SUSCRIPCION = 'suscripcion';

    /*
    |--------------------------------------------------------------------------
    | ORÍGENES DE CONTRATACIÓN
    |--------------------------------------------------------------------------
    */

    public const ORIGEN_WEB = 'web';

    public const ORIGEN_ESTUDIANTE = 'estudiante';

    public const ORIGEN_ADMINISTRACION = 'administracion';

    /*
    |--------------------------------------------------------------------------
    | ASIGNACIÓN MASIVA
    |--------------------------------------------------------------------------
    */

    protected $fillable = [

        'nombre_comprador',
        'email_comprador',
        'telefono_comprador',
        'pais_comprador',
        'idioma',
        'zona_horaria',

    ];

    /*
    |--------------------------------------------------------------------------
    | VALORES PREDETERMINADOS
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'estado' => self::ESTADO_PENDIENTE,

        'origen' => self::ORIGEN_WEB,

        'moneda' => 'USD',

        'descuento' => '0.00',

        'idioma' => 'es',

        'zona_horaria' => 'UTC',

    ];

    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'subtotal' => 'decimal:2',

            'descuento' => 'decimal:2',

            'total' => 'decimal:2',

            'terminos_aceptados_at' => 'datetime',

            'privacidad_aceptada_at' => 'datetime',

            'vence_at' => 'datetime',

            'pagada_at' => 'datetime',

            'cancelada_at' => 'datetime',

            'procesada_at' => 'datetime',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | EVENTOS DEL MODELO
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (Orden $orden) {

            if (blank($orden->uuid)) {

                $orden->uuid = (string) Str::uuid();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICADOR PÚBLICO
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /*
|--------------------------------------------------------------------------
| RELACIONES
|--------------------------------------------------------------------------
*/

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            OrdenItem::class,
            'orden_id'
        );
    }

    public function suscripcion(): HasOne
    {
        return $this->hasOne(
            Suscripcion::class,
            'orden_id'
        );
    }

    public function tieneSuscripcionVinculada(): bool
    {
        return $this->exists && $this->suscripcion()->exists();
    }

    public function puedeCrearSuscripcion(): bool
    {
        return $this->exists
            && $this->isSuscripcion()
            && $this->puedePagarse()
            && !$this->tieneSuscripcionVinculada()
            && $this->items()->count() === 1
            && $this->items()->where('modalidad', 'grupal')
            ->where('tipo_pago', self::PAGO_SUSCRIPCION)
            ->where('cantidad', 1)->exists();
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(
            Pago::class,
            'orden_id'
        );
    }

    public function operaciones(): HasMany
    {
        return $this->hasMany(
            PagoOperacion::class,
            'orden_id'
        );
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(
            PagoWebhook::class,
            'orden_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVACIONES DE CUENTA
    |--------------------------------------------------------------------------
    */

    public function activacionesCuenta(): HasMany
    {
        return $this->hasMany(ActivacionCuenta::class, 'orden_id');
    }

    public function ultimaActivacionCuenta(): HasOne
    {
        return $this->hasOne(ActivacionCuenta::class, 'orden_id')->latestOfMany();
    }

    public function tieneActivacionCuenta(): bool
    {
        return $this->activacionesCuenta()->exists();
    }

    public function tieneActivacionVigente(): bool
    {
        return $this->activacionesCuenta()->vigentes()->exists();
    }

    public function tieneActivacionCompletada(): bool
    {
        return $this->activacionesCuenta()->activadas()->exists();
    }

    public function getEstadoAccesoCuenta(): string
    {
        if (!$this->isPagada() || !$this->tienePagoConfirmado()) {
            return 'pendiente';
        }

        $usuario = $this->user;

        if (!$usuario) {

            $email = Str::lower(trim((string) $this->email_comprador));

            $cuentaExistente = User::query()
                ->where('email', $email)
                ->first();

            if ($cuentaExistente !== null) {

                if (
                    !$cuentaExistente->isActivo()
                    || !$cuentaExistente->isEstudianteActivo()
                    || $cuentaExistente->hasAnyRole(['admin', 'profesor'])
                ) {
                    return 'revision_manual';
                }

                return 'requiere_verificacion_titularidad';
            }

            return 'preparando';
        }

        if (
            !$usuario->isEstudianteActivo()
            || $usuario->hasAnyRole(['admin', 'profesor'])
        ) {
            return 'preparando';
        }

        if ($usuario->puedeAcceder() && $usuario->hasVerifiedEmail()) {
            return 'activada';
        }

        $activacion = $this->ultimaActivacionCuenta;

        if (!$activacion) {
            return 'preparando';
        }

        if (
            (int) $activacion->user_id !== (int) $usuario->id
        ) {
            return 'preparando';
        }

        if (!$activacion->isVigente()) {
            return 'requiere_reenvio';
        }

        if ($activacion->enviado_at !== null) {
            return 'correo_enviado';
        }

        if ($activacion->ultimo_error_envio !== null) {
            return 'requiere_reenvio';
        }

        return 'preparando';
    }

    /*
    |--------------------------------------------------------------------------
    | CONTROL DE ESTADOS
    |--------------------------------------------------------------------------
    */

    public function isPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function isProcesando(): bool
    {
        return $this->estado === self::ESTADO_PROCESANDO;
    }

    public function isPagada(): bool
    {
        return $this->estado === self::ESTADO_PAGADA;
    }

    public function isCancelada(): bool
    {
        return $this->estado === self::ESTADO_CANCELADA;
    }

    public function isFallida(): bool
    {
        return $this->estado === self::ESTADO_FALLIDA;
    }

    public function isReembolsada(): bool
    {
        return $this->estado === self::ESTADO_REEMBOLSADA;
    }

    public function isReembolsadaParcialmente(): bool
    {
        return $this->estado ===
            self::ESTADO_REEMBOLSADA_PARCIALMENTE;
    }

    public function isVencida(): bool
    {
        if ($this->estado === self::ESTADO_VENCIDA) {

            return true;
        }

        if (!$this->isPendiente()) {

            return false;
        }

        return $this->vence_at !== null
            && $this->vence_at->lessThanOrEqualTo(now());
    }

    /*
    |--------------------------------------------------------------------------
    | TIPO DE CONTRATACIÓN
    |--------------------------------------------------------------------------
    */

    public function isSuscripcion(): bool
    {
        return $this->tipo_pago === self::PAGO_SUSCRIPCION;
    }

    public function isPagoUnico(): bool
    {
        return $this->tipo_pago === self::PAGO_UNICO;
    }

    public function tieneRenovacionAutomatica(): bool
    {
        return $this->isSuscripcion();
    }

    /*
    |--------------------------------------------------------------------------
    | CONTROL DEL COMPRADOR
    |--------------------------------------------------------------------------
    */

    public function tieneUsuarioVinculado(): bool
    {
        return $this->user_id !== null;
    }

    public function tieneTerminosAceptados(): bool
    {
        return $this->terminos_aceptados_at !== null
            && filled($this->terminos_version);
    }

    public function tienePrivacidadAceptada(): bool
    {
        return $this->privacidad_aceptada_at !== null
            && filled($this->privacidad_version);
    }

    /*
    |--------------------------------------------------------------------------
    | CONTROL DE PAGOS
    |--------------------------------------------------------------------------
    */

    public function tienePagoConfirmado(): bool
    {
        return $this->pagada_at !== null
            && in_array($this->estado, [

                self::ESTADO_PAGADA,

                self::ESTADO_REEMBOLSADA,

                self::ESTADO_REEMBOLSADA_PARCIALMENTE,

            ], true);
    }

    public function puedePagarse(): bool
    {
        return $this->isPendiente()

            && !$this->isVencida()

            && $this->pagada_at === null

            && $this->procesada_at === null

            && $this->total > 0

            && $this->tieneTerminosAceptados()

            && $this->tienePrivacidadAceptada()

            && $this->items()->exists();
    }

    public function puedeCancelarse(): bool
    {
        return $this->isPendiente()

            && !$this->isVencida()

            && $this->pagada_at === null

            && $this->procesada_at === null;
    }

    /*
    |--------------------------------------------------------------------------
    | CONTROL DEL PROCESAMIENTO
    |--------------------------------------------------------------------------
    */

    public function isProcesada(): bool
    {
        return $this->procesada_at !== null;
    }

    public function puedeProcesarse(): bool
    {
        return $this->isPagada()

            && $this->tienePagoConfirmado()

            && !$this->isProcesada()

            && $this->items()->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | FORMATO DE IMPORTES
    |--------------------------------------------------------------------------
    */

    public function getTotalFormateado(
        ?string $idioma = null
    ): string {

        $idioma = $idioma ?? app()->getLocale();

        [$entero, $decimal] = array_pad(
            explode('.', (string) $this->total, 2),
            2,
            '00'
        );

        $separadorMiles = $idioma === 'en' ? ',' : '.';

        $separadorDecimal = $idioma === 'en' ? '.' : ',';

        $entero = preg_replace(
            '/\B(?=(\d{3})+(?!\d))/',
            $separadorMiles,
            $entero
        );

        return $entero
            . $separadorDecimal
            . str_pad($decimal, 2, '0')
            . ' '
            . $this->moneda;
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES DE CONSULTA
    |--------------------------------------------------------------------------
    */

    public function scopePendientes(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_PENDIENTE
        );
    }

    public function scopeProcesando(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_PROCESANDO
        );
    }

    public function scopePagadas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_PAGADA
        );
    }

    public function scopeCanceladas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_CANCELADA
        );
    }

    public function scopeVencidas(
        Builder $query
    ): Builder {

        return $query->where(function (Builder $query) {

            $query->where(
                'estado',
                self::ESTADO_VENCIDA
            )

                ->orWhere(function (Builder $query) {

                    $query->where(
                        'estado',
                        self::ESTADO_PENDIENTE
                    )

                        ->whereNotNull('vence_at')

                        ->where('vence_at', '<=', now());
                });
        });
    }

    public function scopeSuscripciones(
        Builder $query
    ): Builder {

        return $query->where(
            'tipo_pago',
            self::PAGO_SUSCRIPCION
        );
    }

    public function scopePagosUnicos(
        Builder $query
    ): Builder {

        return $query->where(
            'tipo_pago',
            self::PAGO_UNICO
        );
    }

    public function scopeProcesadas(
        Builder $query
    ): Builder {

        return $query->whereNotNull('procesada_at');
    }

    public function scopePendientesDeProcesamiento(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_PAGADA
        )

            ->whereNotNull('pagada_at')

            ->whereNull('procesada_at');
    }

    public function scopePorUsuario(
        Builder $query,
        int $userId
    ): Builder {

        return $query->where('user_id', $userId);
    }

    public function scopePorEmail(
        Builder $query,
        string $email
    ): Builder {

        return $query->where(
            'email_comprador',
            Str::lower(trim($email))
        );
    }

    public function scopeConSuscripcion(Builder $query): Builder
    {
        return $query->whereHas('suscripcion');
    }

    public function scopeSinSuscripcion(Builder $query): Builder
    {
        return $query->whereDoesntHave('suscripcion');
    }

    public function scopeRecientes(
        Builder $query
    ): Builder {

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
