<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EncuentroEstudiante extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'encuentro_estudiantes';

    /*
    |--------------------------------------------------------------------------
    | Constantes de estado
    |--------------------------------------------------------------------------
    */

    public const ESTADO_CONFIRMADO = 'confirmado';

    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADO_REPROGRAMADO = 'reprogramado';

    public const ESTADO_INHABILITADO = 'inhabilitado';

    /*
    |--------------------------------------------------------------------------
    | Constantes de asistencia
    |--------------------------------------------------------------------------
    */

    public const ASISTENCIA_PENDIENTE = 'pendiente';

    public const ASISTENCIA_PRESENTE = 'presente';

    public const ASISTENCIA_AUSENTE = 'ausente';

    public const ASISTENCIA_JUSTIFICADO = 'justificado';

    public const ASISTENCIA_NO_APLICA = 'no_aplica';

    /*
    |--------------------------------------------------------------------------
    | Constantes de origen
    |--------------------------------------------------------------------------
    */

    public const ORIGEN_RESERVA_ESTUDIANTE = 'reserva_estudiante';

    public const ORIGEN_ADMINISTRACION = 'administracion';

    public const ORIGEN_AUTOMATICO = 'automatico';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'encuentro_id',
        'estudiante_id',
        'grupo_estudiante_id',
        'estado',
        'asistencia',
        'origen',
        'inscrito_at',
        'cancelado_at',
        'cancelado_por',
        'motivo_cancelacion',
        'asistencia_registrada_at',
        'asistencia_registrada_por',
        'observaciones',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversión de atributos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'inscrito_at' => 'immutable_datetime',
            'cancelado_at' => 'immutable_datetime',
            'asistencia_registrada_at' => 'immutable_datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function encuentro(): BelongsTo
    {
        return $this->belongsTo(
            Encuentro::class,
            'encuentro_id'
        );
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(
            Estudiante::class,
            'estudiante_id'
        );
    }

    public function grupoEstudiante(): BelongsTo
    {
        return $this->belongsTo(
            GrupoEstudiante::class,
            'grupo_estudiante_id'
        );
    }

    public function usuarioCancelacion(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'cancelado_por'
        );
    }

    public function usuarioRegistroAsistencia(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'asistencia_registrada_por'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por estado
    |--------------------------------------------------------------------------
    */

    public function scopeConfirmados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_CONFIRMADO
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

    public function scopeInhabilitados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_INHABILITADO
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por asistencia
    |--------------------------------------------------------------------------
    */

    public function scopeAsistenciaPendiente(
        Builder $query
    ): Builder {
        return $query->where(
            'asistencia',
            self::ASISTENCIA_PENDIENTE
        );
    }

    public function scopePresentes(
        Builder $query
    ): Builder {
        return $query->where(
            'asistencia',
            self::ASISTENCIA_PRESENTE
        );
    }

    public function scopeAusentes(
        Builder $query
    ): Builder {
        return $query->where(
            'asistencia',
            self::ASISTENCIA_AUSENTE
        );
    }

    public function scopeJustificados(
        Builder $query
    ): Builder {
        return $query->where(
            'asistencia',
            self::ASISTENCIA_JUSTIFICADO
        );
    }

    public function scopeAsistenciaNoAplica(
        Builder $query
    ): Builder {
        return $query->where(
            'asistencia',
            self::ASISTENCIA_NO_APLICA
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por relaciones
    |--------------------------------------------------------------------------
    */

    public function scopeDelEstudiante(
        Builder $query,
        int $estudianteId
    ): Builder {
        return $query->where(
            'estudiante_id',
            $estudianteId
        );
    }

    public function scopeDelEncuentro(
        Builder $query,
        int $encuentroId
    ): Builder {
        return $query->where(
            'encuentro_id',
            $encuentroId
        );
    }

    public function scopeIndividuales(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'encuentro',
            fn (Builder $encuentro) => $encuentro
                ->individuales()
        );
    }

    public function scopeGrupales(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'encuentro',
            fn (Builder $encuentro) => $encuentro
                ->grupales()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Próximos encuentros
    |--------------------------------------------------------------------------
    */

    public function scopeProximos(
        Builder $query
    ): Builder {
        return $query
            ->confirmados()
            ->whereHas(
                'encuentro',
                fn (Builder $encuentro) => $encuentro
                    ->programados()
                    ->futuros()
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Asistencias pendientes de registro
    |--------------------------------------------------------------------------
    */

    public function scopePendientesDeAsistencia(
        Builder $query
    ): Builder {
        return $query
            ->confirmados()
            ->asistenciaPendiente()
            ->whereHas(
                'encuentro',
                fn (Builder $encuentro) => $encuentro
                    ->where('fin_at', '<=', now('UTC'))
                    ->whereIn('estado', [
                        Encuentro::ESTADO_PROGRAMADO,
                        Encuentro::ESTADO_REALIZADO,
                        Encuentro::ESTADO_NO_REALIZADO,
                    ])
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de estado
    |--------------------------------------------------------------------------
    */

    public function estaConfirmado(): bool
    {
        return $this->estado
            === self::ESTADO_CONFIRMADO;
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

    public function estaInhabilitado(): bool
    {
        return $this->estado
            === self::ESTADO_INHABILITADO;
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de asistencia
    |--------------------------------------------------------------------------
    */

    public function tieneAsistenciaPendiente(): bool
    {
        return $this->asistencia
            === self::ASISTENCIA_PENDIENTE;
    }

    public function estuvoPresente(): bool
    {
        return $this->asistencia
            === self::ASISTENCIA_PRESENTE;
    }

    public function estuvoAusente(): bool
    {
        return $this->asistencia
            === self::ASISTENCIA_AUSENTE;
    }

    public function tieneAusenciaJustificada(): bool
    {
        return $this->asistencia
            === self::ASISTENCIA_JUSTIFICADO;
    }

    public function asistenciaNoAplica(): bool
    {
        return $this->asistencia
            === self::ASISTENCIA_NO_APLICA;
    }

    public function tieneAsistenciaRegistrada(): bool
    {
        return in_array($this->asistencia, [
            self::ASISTENCIA_PRESENTE,
            self::ASISTENCIA_AUSENTE,
            self::ASISTENCIA_JUSTIFICADO,
        ], true)
            && $this->asistencia_registrada_at !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de modalidad
    |--------------------------------------------------------------------------
    */

    public function esIndividual(): bool
    {
        return $this->encuentro->esIndividual();
    }

    public function esGrupal(): bool
    {
        return $this->encuentro->esGrupal();
    }

    public function tienePertenenciaGrupal(): bool
    {
        return $this->grupo_estudiante_id !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Control de registro de asistencia
    |--------------------------------------------------------------------------
    */

    public function requiereRegistroAsistencia(): bool
    {
        return $this->estaConfirmado()
            && $this->tieneAsistenciaPendiente()
            && $this->encuentro->haFinalizadoHorario()
            && in_array($this->encuentro->estado, [
                Encuentro::ESTADO_PROGRAMADO,
                Encuentro::ESTADO_REALIZADO,
                Encuentro::ESTADO_NO_REALIZADO,
            ], true);
    }
}