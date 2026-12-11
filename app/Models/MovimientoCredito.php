<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MovimientoCredito extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'movimientos_creditos';

    /*
    |--------------------------------------------------------------------------
    | Marcas temporales
    |--------------------------------------------------------------------------
    */

    public const UPDATED_AT = null;

    /*
    |--------------------------------------------------------------------------
    | Tipos de movimiento
    |--------------------------------------------------------------------------
    */

    public const TIPO_GENERACION = 'generacion';

    public const TIPO_RESERVA = 'reserva';

    public const TIPO_CONSUMO = 'consumo';

    public const TIPO_RESTITUCION = 'restitucion';

    public const TIPO_REPROGRAMACION = 'reprogramacion';

    public const TIPO_VENCIMIENTO = 'vencimiento';

    public const TIPO_REVOCACION = 'revocacion';

    public const TIPO_AJUSTE = 'ajuste';

    /*
    |--------------------------------------------------------------------------
    | Constantes de origen
    |--------------------------------------------------------------------------
    */

    public const ORIGEN_SISTEMA = 'sistema';

    public const ORIGEN_ESTUDIANTE = 'estudiante';

    public const ORIGEN_ADMINISTRACION = 'administracion';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'credito_clase_id',
        'tipo',
        'estado_anterior',
        'estado_nuevo',
        'encuentro_anterior_id',
        'encuentro_nuevo_id',
        'vencimiento_anterior_at',
        'vencimiento_nuevo_at',
        'pago_reembolso_id',
        'origen',
        'usuario_id',
        'motivo',
        'observaciones',
        'clave_idempotencia',
        'fecha_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversión de atributos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'vencimiento_anterior_at' => 'immutable_datetime',
            'vencimiento_nuevo_at' => 'immutable_datetime',
            'fecha_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Eventos del modelo
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (MovimientoCredito $movimiento) {

            if (empty($movimiento->uuid)) {
                $movimiento->uuid = (string) Str::uuid();
            }

            if ($movimiento->fecha_at === null) {
                $movimiento->fecha_at = now('UTC');
            }
        });

        static::updating(function (MovimientoCredito $movimiento) {

            throw new \LogicException(
                'Los movimientos de créditos no pueden modificarse.'
            );
        });

        static::deleting(function (MovimientoCredito $movimiento) {

            throw new \LogicException(
                'Los movimientos de créditos no pueden eliminarse.'
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Identificador público
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function creditoClase(): BelongsTo
    {
        return $this->belongsTo(
            CreditoClase::class,
            'credito_clase_id'
        );
    }

    public function encuentroAnterior(): BelongsTo
    {
        return $this->belongsTo(
            Encuentro::class,
            'encuentro_anterior_id'
        );
    }

    public function encuentroNuevo(): BelongsTo
    {
        return $this->belongsTo(
            Encuentro::class,
            'encuentro_nuevo_id'
        );
    }

    public function pagoReembolso(): BelongsTo
    {
        return $this->belongsTo(
            PagoReembolso::class,
            'pago_reembolso_id'
        );
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'usuario_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por tipo
    |--------------------------------------------------------------------------
    */

    public function scopeGeneraciones(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_GENERACION
        );
    }

    public function scopeReservas(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_RESERVA
        );
    }

    public function scopeConsumos(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_CONSUMO
        );
    }

    public function scopeRestituciones(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_RESTITUCION
        );
    }

    public function scopeReprogramaciones(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_REPROGRAMACION
        );
    }

    public function scopeVencimientos(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_VENCIMIENTO
        );
    }

    public function scopeRevocaciones(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_REVOCACION
        );
    }

    public function scopeAjustes(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_AJUSTE
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por origen
    |--------------------------------------------------------------------------
    */

    public function scopeDelSistema(
        Builder $query
    ): Builder {
        return $query->where(
            'origen',
            self::ORIGEN_SISTEMA
        );
    }

    public function scopeDeEstudiantes(
        Builder $query
    ): Builder {
        return $query->where(
            'origen',
            self::ORIGEN_ESTUDIANTE
        );
    }

    public function scopeDeAdministracion(
        Builder $query
    ): Builder {
        return $query->where(
            'origen',
            self::ORIGEN_ADMINISTRACION
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por relaciones
    |--------------------------------------------------------------------------
    */

    public function scopeDelCredito(
        Builder $query,
        int $creditoId
    ): Builder {
        return $query->where(
            'credito_clase_id',
            $creditoId
        );
    }

    public function scopeDelUsuario(
        Builder $query,
        int $usuarioId
    ): Builder {
        return $query->where(
            'usuario_id',
            $usuarioId
        );
    }

    public function scopeDelEstudiante(
        Builder $query,
        int $estudianteId
    ): Builder {
        return $query->whereHas(
            'creditoClase',
            fn (Builder $credito) => $credito
                ->delEstudiante($estudianteId)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ordenamiento
    |--------------------------------------------------------------------------
    */

    public function scopeCronologicos(
        Builder $query
    ): Builder {
        return $query
            ->orderBy('fecha_at')
            ->orderBy('id');
    }

    public function scopeRecientes(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('fecha_at')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de tipo
    |--------------------------------------------------------------------------
    */

    public function esGeneracion(): bool
    {
        return $this->tipo === self::TIPO_GENERACION;
    }

    public function esReserva(): bool
    {
        return $this->tipo === self::TIPO_RESERVA;
    }

    public function esConsumo(): bool
    {
        return $this->tipo === self::TIPO_CONSUMO;
    }

    public function esRestitucion(): bool
    {
        return $this->tipo === self::TIPO_RESTITUCION;
    }

    public function esReprogramacion(): bool
    {
        return $this->tipo === self::TIPO_REPROGRAMACION;
    }

    public function esVencimiento(): bool
    {
        return $this->tipo === self::TIPO_VENCIMIENTO;
    }

    public function esRevocacion(): bool
    {
        return $this->tipo === self::TIPO_REVOCACION;
    }

    public function esAjuste(): bool
    {
        return $this->tipo === self::TIPO_AJUSTE;
    }

    /*
    |--------------------------------------------------------------------------
    | Control de cambios
    |--------------------------------------------------------------------------
    */

    public function cambioEstado(): bool
    {
        return $this->estado_anterior
            !== $this->estado_nuevo;
    }

    public function cambioEncuentro(): bool
    {
        return $this->encuentro_anterior_id
            !== $this->encuentro_nuevo_id;
    }

    public function cambioVencimiento(): bool
    {
        $anterior = $this->vencimiento_anterior_at;
        $nuevo = $this->vencimiento_nuevo_at;

        if ($anterior === null || $nuevo === null) {
            return $anterior !== $nuevo;
        }

        return !$anterior->equalTo($nuevo);
    }

    public function tieneReembolsoAsociado(): bool
    {
        return $this->pago_reembolso_id !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Identificación del origen
    |--------------------------------------------------------------------------
    */

    public function esAutomatico(): bool
    {
        return $this->origen === self::ORIGEN_SISTEMA;
    }

    public function fueRealizadoPorEstudiante(): bool
    {
        return $this->origen === self::ORIGEN_ESTUDIANTE;
    }

    public function fueRealizadoPorAdministracion(): bool
    {
        return $this->origen === self::ORIGEN_ADMINISTRACION;
    }
}