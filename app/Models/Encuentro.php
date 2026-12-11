<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Encuentro extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'encuentros';

    /*
    |--------------------------------------------------------------------------
    | Constantes de modalidad
    |--------------------------------------------------------------------------
    */

    public const MODALIDAD_INDIVIDUAL = 'individual';

    public const MODALIDAD_GRUPAL = 'grupal';

    /*
    |--------------------------------------------------------------------------
    | Constantes de estado
    |--------------------------------------------------------------------------
    */

    public const ESTADO_PROGRAMADO = 'programado';

    public const ESTADO_REALIZADO = 'realizado';

    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADO_REPROGRAMADO = 'reprogramado';

    public const ESTADO_NO_REALIZADO = 'no_realizado';

    /*
    |--------------------------------------------------------------------------
    | Constantes de origen
    |--------------------------------------------------------------------------
    */

    public const ORIGEN_ADMINISTRACION = 'administracion';

    public const ORIGEN_RESERVA_ESTUDIANTE = 'reserva_estudiante';

    public const ORIGEN_AUTOMATICO = 'automatico';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'grupo_id',
        'disponibilidad_id',
        'modalidad',
        'titulo',
        'descripcion',
        'inicio_at',
        'fin_at',
        'duracion_minutos',
        'descanso_minutos',
        'estado',
        'origen',
        'enlace_reunion',
        'encuentro_anterior_id',
        'cancelado_at',
        'cancelado_por',
        'motivo_cancelacion',
        'realizado_at',
        'observaciones',
        'encuentro_recuperado_id',
        'motivo_finalizacion',
        'finalizado_at',
        'finalizado_por',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversión de atributos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'inicio_at' => 'immutable_datetime',
            'fin_at' => 'immutable_datetime',
            'duracion_minutos' => 'integer',
            'descanso_minutos' => 'integer',
            'cancelado_at' => 'immutable_datetime',
            'realizado_at' => 'immutable_datetime',
            'encuentro_recuperado_id' => 'integer',
            'finalizado_at' => 'immutable_datetime',
            'finalizado_por' => 'integer',
        ];
    }

    /*
|--------------------------------------------------------------------------
| MOTIVOS DE FINALIZACIÓN GRUPAL
|--------------------------------------------------------------------------
*/

    public const FINALIZACION_REALIZADO =
    'realizado';

    public const FINALIZACION_AUSENCIA_TOTAL_ESTUDIANTES =
    'ausencia_total_estudiantes';

    public const FINALIZACION_AUSENCIA_PROFESORA =
    'ausencia_profesora';
    /*
    |--------------------------------------------------------------------------
    | Eventos del modelo
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (Encuentro $encuentro) {

            if (empty($encuentro->uuid)) {
                $encuentro->uuid = (string) Str::uuid();
            }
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

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(
            Grupo::class,
            'grupo_id'
        );
    }

    public function disponibilidad(): BelongsTo
    {
        return $this->belongsTo(
            Disponibilidad::class,
            'disponibilidad_id'
        );
    }

    public function participantes(): HasMany
    {
        return $this->hasMany(
            EncuentroEstudiante::class,
            'encuentro_id'
        );
    }

    public function participantesConfirmados(): HasMany
    {
        return $this->participantes()
            ->where('estado', 'confirmado');
    }

    public function creditoClase(): HasOne
    {
        return $this->hasOne(
            CreditoClase::class,
            'encuentro_id'
        );
    }

    public function usuarioCancelacion(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'cancelado_por'
        );
    }

    /*
|--------------------------------------------------------------------------
| ENCUENTROS RECUPERATORIOS
|--------------------------------------------------------------------------
*/

    public function encuentroRecuperado(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'encuentro_recuperado_id'
        );
    }


    public function encuentroRecuperatorio(): HasOne
    {
        return $this->hasOne(
            self::class,
            'encuentro_recuperado_id'
        );
    }


    /*
|--------------------------------------------------------------------------
| RESPONSABLE DE FINALIZACIÓN
|--------------------------------------------------------------------------
*/

    public function finalizadoPor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'finalizado_por'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones de reprogramación
    |--------------------------------------------------------------------------
    */

    public function encuentroAnterior(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'encuentro_anterior_id'
        );
    }

    public function encuentroPosterior(): HasOne
    {
        return $this->hasOne(
            self::class,
            'encuentro_anterior_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por modalidad
    |--------------------------------------------------------------------------
    */

    public function scopeIndividuales(
        Builder $query
    ): Builder {
        return $query->where(
            'modalidad',
            self::MODALIDAD_INDIVIDUAL
        );
    }

    public function scopeGrupales(
        Builder $query
    ): Builder {
        return $query->where(
            'modalidad',
            self::MODALIDAD_GRUPAL
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por estado
    |--------------------------------------------------------------------------
    */

    public function scopeProgramados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_PROGRAMADO
        );
    }

    public function scopeRealizados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_REALIZADO
        );
    }

    public function scopeCancelados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_CANCELADO
        );
    }

    public function scopeReprogramados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_REPROGRAMADO
        );
    }

    public function scopeNoRealizados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_NO_REALIZADO
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta temporal
    |--------------------------------------------------------------------------
    */

    public function scopeFuturos(
        Builder $query
    ): Builder {
        return $query->where(
            'inicio_at',
            '>',
            now('UTC')
        );
    }

    public function scopePasados(
        Builder $query
    ): Builder {
        return $query->where(
            'fin_at',
            '<=',
            now('UTC')
        );
    }

    public function scopeProximos(
        Builder $query
    ): Builder {
        return $query
            ->programados()
            ->futuros()
            ->orderBy('inicio_at');
    }

    public function scopeEnCurso(
        Builder $query
    ): Builder {
        $ahora = now('UTC');

        return $query
            ->programados()
            ->where('inicio_at', '<=', $ahora)
            ->where('fin_at', '>', $ahora);
    }

    public function scopePendientesDeResolucion(
        Builder $query
    ): Builder {
        return $query
            ->programados()
            ->where('fin_at', '<=', now('UTC'));
    }

    public function scopeEntreFechas(
        Builder $query,
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): Builder {
        return $query
            ->where(
                'inicio_at',
                '<',
                $fin->copy()->utc()
            )
            ->where(
                'fin_at',
                '>',
                $inicio->copy()->utc()
            );
    }

    public function scopeDelGrupo(
        Builder $query,
        int $grupoId
    ): Builder {
        return $query->where(
            'grupo_id',
            $grupoId
        );
    }

    public function scopeOrdenados(
        Builder $query
    ): Builder {
        return $query
            ->orderBy('inicio_at')
            ->orderBy('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de modalidad
    |--------------------------------------------------------------------------
    */

    public function esIndividual(): bool
    {
        return $this->modalidad
            === self::MODALIDAD_INDIVIDUAL;
    }

    public function esGrupal(): bool
    {
        return $this->modalidad
            === self::MODALIDAD_GRUPAL;
    }

    /*
|--------------------------------------------------------------------------
| SCOPES DE RECUPERACIÓN Y FINALIZACIÓN
|--------------------------------------------------------------------------
*/

    public function scopeRecuperatorios(
        Builder $query
    ): Builder {

        return $query->whereNotNull(
            'encuentro_recuperado_id'
        );
    }


    public function scopeOrdinarios(
        Builder $query
    ): Builder {

        return $query->whereNull(
            'encuentro_recuperado_id'
        );
    }


    public function scopePendientesDeFinalizacion(
        Builder $query
    ): Builder {

        return $query
            ->where('estado', 'programado')
            ->where('fin_at', '<=', now('UTC'));
    }


    public function scopeFinalizados(
        Builder $query
    ): Builder {

        return $query->whereIn(
            'estado',
            [
                'realizado',
                'no_realizado',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de estado
    |--------------------------------------------------------------------------
    */

    public function estaProgramado(): bool
    {
        return $this->estado
            === self::ESTADO_PROGRAMADO;
    }

    public function estaRealizado(): bool
    {
        return $this->estado
            === self::ESTADO_REALIZADO;
    }

    public function estaCancelado(): bool
    {
        return $this->estado
            === self::ESTADO_CANCELADO;
    }

    public function estaReprogramado(): bool
    {
        return $this->estado
            === self::ESTADO_REPROGRAMADO;
    }

    public function noFueRealizado(): bool
    {
        return $this->estado
            === self::ESTADO_NO_REALIZADO;
    }

    public function tieneEstadoFinal(): bool
    {
        return in_array($this->estado, [
            self::ESTADO_REALIZADO,
            self::ESTADO_CANCELADO,
            self::ESTADO_REPROGRAMADO,
            self::ESTADO_NO_REALIZADO,
        ], true);
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos temporales
    |--------------------------------------------------------------------------
    */

    public function esFuturo(): bool
    {
        return $this->inicio_at->gt(now('UTC'));
    }

    public function haComenzado(): bool
    {
        return $this->inicio_at->lte(now('UTC'));
    }

    public function haFinalizadoHorario(): bool
    {
        return $this->fin_at->lte(now('UTC'));
    }

    public function estaEnCurso(): bool
    {
        $ahora = now('UTC');

        return $this->estaProgramado()
            && $this->inicio_at->lte($ahora)
            && $this->fin_at->gt($ahora);
    }

    public function requiereResolucion(): bool
    {
        return $this->estaProgramado()
            && $this->haFinalizadoHorario();
    }

    /*
    |--------------------------------------------------------------------------
    | Duración y descanso
    |--------------------------------------------------------------------------
    */

    public function duracionTotalMinutos(): int
    {
        return $this->duracion_minutos
            + $this->descanso_minutos;
    }

    public function finConDescanso(): CarbonInterface
    {
        return $this->fin_at
            ->addMinutes($this->descanso_minutos);
    }

    /*
    |--------------------------------------------------------------------------
    | Control de superposiciones
    |--------------------------------------------------------------------------
    */

    public function seSuperponeCon(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        int $descansoMinutos = 0
    ): bool {
        $finPropuesto = $fin->copy()
            ->addMinutes($descansoMinutos);

        return $this->inicio_at->lt($finPropuesto)
            && $this->finConDescanso()->gt($inicio);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancelaciones
    |--------------------------------------------------------------------------
    */

    public function horasHastaInicio(): float
    {
        $segundos = now('UTC')
            ->diffInSeconds($this->inicio_at, false);

        return max(0, $segundos / 3600);
    }

    public function cumpleAnticipacionCancelacion(
        int $horas
    ): bool {
        if (!$this->estaProgramado() || !$this->esFuturo()) {
            return false;
        }

        return $this->inicio_at->gte(
            now('UTC')->addHours($horas)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Reprogramaciones
    |--------------------------------------------------------------------------
    */

    public function provieneDeReprogramacion(): bool
    {
        return $this->encuentro_anterior_id !== null;
    }

    public function tieneEncuentroPosterior(): bool
    {
        return $this->encuentroPosterior()->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Participantes
    |--------------------------------------------------------------------------
    */

    public function cantidadParticipantesConfirmados(): int
    {
        return $this->participantesConfirmados()->count();
    }

    /*
    |--------------------------------------------------------------------------
    | Enlace de reunión
    |--------------------------------------------------------------------------
    */

    public function tieneEnlaceReunion(): bool
    {
        return filled($this->enlace_reunion);
    }

    /*
|--------------------------------------------------------------------------
| MÉTODOS AUXILIARES DE RECUPERACIÓN
|--------------------------------------------------------------------------
*/

    public function esRecuperatorio(): bool
    {
        return $this->encuentro_recuperado_id !== null;
    }


    public function tieneRecuperatorio(): bool
    {
        return $this->encuentroRecuperatorio()->exists();
    }


    public function requiereRecuperacion(): bool
    {
        return $this->modalidad === 'grupal'
            && $this->estado === 'no_realizado'
            && $this->motivo_finalizacion ===
            self::FINALIZACION_AUSENCIA_PROFESORA;
    }


    public function puedeGenerarRecuperatorio(): bool
    {
        return $this->requiereRecuperacion()
            && !$this->tieneRecuperatorio();
    }


    /*
|--------------------------------------------------------------------------
| MÉTODOS AUXILIARES DE FINALIZACIÓN
|--------------------------------------------------------------------------
*/

    public function estaFinalizado(): bool
    {
        return in_array(
            $this->estado,
            [
                'realizado',
                'no_realizado',
            ],
            true
        );
    }


    public function estaPendienteDeFinalizacion(): bool
    {
        return $this->estado === 'programado'
            && $this->fin_at !== null
            && $this->fin_at->lte(now('UTC'));
    }


    public function tieneFinalizacionRegistrada(): bool
    {
        return $this->estaFinalizado()
            && $this->finalizado_at !== null
            && $this->finalizado_por !== null
            && $this->motivo_finalizacion !== null;
    }
}
