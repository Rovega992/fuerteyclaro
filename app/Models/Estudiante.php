<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Estudiante extends Model
{
    use HasFactory;


    /*
    |--------------------------------------------------------------------------
    | Tabla asociada
    |--------------------------------------------------------------------------
    */

    protected $table = 'estudiantes';


    /*
    |--------------------------------------------------------------------------
    | Niveles de español permitidos
    |--------------------------------------------------------------------------
    */

    public const NIVELES_ESPANOL = [

        'A1',
        'A2',
        'B1',
        'B2',
        'C1',
        'C2',

    ];


    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [

        'user_id',
        'idioma_nativo',
        'nivel_espanol',
        'objetivos',
        'intereses',
        'fecha_alta',

    ];


    /*
    |--------------------------------------------------------------------------
    | Campos ocultos en la serialización
    |--------------------------------------------------------------------------
    */

    protected $hidden = [

        'observaciones',

    ];


    /*
    |--------------------------------------------------------------------------
    | Valores predeterminados
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'activo' => true,

    ];


    /*
    |--------------------------------------------------------------------------
    | Conversión de tipos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'fecha_alta' => 'date',

            'activo' => 'boolean',

        ];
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
    | Relaciones con grupos
    |--------------------------------------------------------------------------
    */

    public function grupos(): HasMany
    {
        return $this->hasMany(
            GrupoEstudiante::class,
            'estudiante_id'
        );
    }


    public function grupoVigente(): HasOne
    {
        return $this->hasOne(
            GrupoEstudiante::class,
            'estudiante_id'
        )->whereIn('estado', [

            GrupoEstudiante::ESTADO_ACTIVO,
            GrupoEstudiante::ESTADO_EN_GRACIA,

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Relaciones con encuentros
    |--------------------------------------------------------------------------
    */

    public function participaciones(): HasMany
    {
        return $this->hasMany(
            EncuentroEstudiante::class,
            'estudiante_id'
        );
    }


    public function participacionesIndividuales(): HasMany
    {
        return $this->participaciones()
            ->individuales();
    }


    public function participacionesGrupales(): HasMany
    {
        return $this->participaciones()
            ->grupales();
    }


    public function proximasParticipaciones(): HasMany
    {
        return $this->participaciones()
            ->proximos();
    }


    /*
    |--------------------------------------------------------------------------
    | Relaciones con créditos individuales
    |--------------------------------------------------------------------------
    */

    public function creditosClases(): HasMany
    {
        return $this->hasMany(
            CreditoClase::class,
            'estudiante_id'
        );
    }


    public function creditosDisponibles(): HasMany
    {
        return $this->creditosClases()
            ->disponiblesVigentes()
            ->porVencimiento();
    }


    public function creditosReservados(): HasMany
    {
        return $this->creditosClases()
            ->reservados();
    }


    public function creditosConsumidos(): HasMany
    {
        return $this->creditosClases()
            ->consumidos();
    }


    public function creditosVencidos(): HasMany
    {
        return $this->creditosClases()
            ->vencidos();
    }


    public function creditosRevocados(): HasMany
    {
        return $this->creditosClases()
            ->revocados();
    }


    /*
    |--------------------------------------------------------------------------
    | Relaciones con períodos de membresías
    |--------------------------------------------------------------------------
    */

    public function periodosMembresias(): HasMany
    {
        return $this->hasMany(
            PeriodoMembresia::class,
            'estudiante_id'
        );
    }


    public function periodosMembresiasVigentes(): HasMany
    {
        return $this->periodosMembresias()
            ->conCoberturaActual();
    }


    public function periodosMembresiasFuturos(): HasMany
    {
        return $this->periodosMembresias()
            ->futuros()
            ->cronologicos();
    }


    /*
    |--------------------------------------------------------------------------
    | Estado del perfil académico
    |--------------------------------------------------------------------------
    */

    public function isActivo(): bool
    {
        return $this->activo;
    }


    /*
    |--------------------------------------------------------------------------
    | Habilitación efectiva del estudiante
    |--------------------------------------------------------------------------
    */

    public function isHabilitado(): bool
    {
        return $this->activo
            && $this->user !== null
            && $this->user->isActivo()
            && $this->user->isEstudiante();
    }


    /*
    |--------------------------------------------------------------------------
    | Habilitación para realizar nuevas reservas
    |--------------------------------------------------------------------------
    */

    public function puedeReservar(): bool
    {
        return $this->isHabilitado();
    }


    /*
    |--------------------------------------------------------------------------
    | Habilitación para operaciones académicas
    |--------------------------------------------------------------------------
    */

    public function tieneAccesoAcademico(): bool
    {
        return $this->isHabilitado()
            && $this->user->puedeAcceder()
            && $this->user->hasVerifiedEmail()
            && !$this->user->isAdmin()
            && !$this->user->isProfesor();
    }


    /*
    |--------------------------------------------------------------------------
    | Verificar nivel de español
    |--------------------------------------------------------------------------
    */

    public function tieneNivelAsignado(): bool
    {
        return in_array(
            $this->nivel_espanol,
            self::NIVELES_ESPANOL,
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Control de créditos individuales
    |--------------------------------------------------------------------------
    */

    public function cantidadCreditosDisponibles(): int
    {
        return $this->creditosDisponibles()->count();
    }


    public function cantidadCreditosReservados(): int
    {
        return $this->creditosReservados()->count();
    }


    public function cantidadCreditosConsumidos(): int
    {
        return $this->creditosConsumidos()->count();
    }


    public function cantidadCreditosVencidos(): int
    {
        return $this->creditosVencidos()->count();
    }


    public function cantidadCreditosRevocados(): int
    {
        return $this->creditosRevocados()->count();
    }


    public function tieneCreditosDisponibles(): bool
    {
        return $this->creditosDisponibles()->exists();
    }


    public function obtenerProximoCreditoDisponible(): ?CreditoClase
    {
        return $this->creditosDisponibles()->first();
    }


    public function puedeReservarClaseIndividual(): bool
    {
        return $this->tieneAccesoAcademico()
            && $this->tieneCreditosDisponibles();
    }


    /*
    |--------------------------------------------------------------------------
    | Control de membresías
    |--------------------------------------------------------------------------
    */

    public function tieneMembresiaVigente(): bool
    {
        return $this->periodosMembresiasVigentes()
            ->exists();
    }


    public function tieneMembresiaEn(
        CarbonInterface $fecha
    ): bool {
        return $this->periodosMembresias()
            ->conCoberturaEn($fecha)
            ->exists();
    }


    public function obtenerPeriodoMembresiaVigente(): ?PeriodoMembresia
    {
        return $this->periodosMembresiasVigentes()
            ->orderByDesc('fin_at')
            ->orderByDesc('id')
            ->first();
    }


    public function obtenerUltimoPeriodoMembresia(): ?PeriodoMembresia
    {
        return $this->periodosMembresias()
            ->recientes()
            ->first();
    }


    /*
    |--------------------------------------------------------------------------
    | Control de pertenencia grupal
    |--------------------------------------------------------------------------
    */

    public function tieneGrupoAsignado(): bool
    {
        return $this->grupoVigente()->exists();
    }


    public function obtenerPertenenciaGrupal(): ?GrupoEstudiante
    {
        return $this->grupoVigente()->first();
    }


    public function obtenerGrupoActual(): ?Grupo
    {
        $pertenencia = $this->grupoVigente()
            ->with('grupo')
            ->first();

        return $pertenencia?->grupo;
    }


    public function estaEnGraciaGrupal(): bool
    {
        return $this->grupoVigente()
            ->where(
                'estado',
                GrupoEstudiante::ESTADO_EN_GRACIA
            )
            ->exists();
    }


    public function tienePertenenciaGrupalActiva(): bool
    {
        return $this->grupoVigente()
            ->where(
                'estado',
                GrupoEstudiante::ESTADO_ACTIVO
            )
            ->exists();
    }


    /*
    |--------------------------------------------------------------------------
    | Condiciones básicas para seleccionar un grupo
    |--------------------------------------------------------------------------
    */

    public function cumpleCondicionesSeleccionGrupo(): bool
    {
        return $this->tieneAccesoAcademico()
            && $this->tieneMembresiaVigente()
            && !$this->tieneGrupoAsignado();
    }


    /*
    |--------------------------------------------------------------------------
    | Condiciones básicas de participación grupal
    |--------------------------------------------------------------------------
    */

    public function cumpleCondicionesParticipacionGrupal(): bool
    {
        if (!$this->tieneAccesoAcademico()) {
            return false;
        }

        if (!$this->tieneMembresiaVigente()) {
            return false;
        }

        $pertenencia = $this->grupoVigente()
            ->with('grupo')
            ->first();

        return $pertenencia !== null
            && $pertenencia->estaActivo()
            && $pertenencia->grupo !== null
            && $pertenencia->grupo->estaActivo();
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar perfiles activos
    |--------------------------------------------------------------------------
    */

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estudiantes.activo', true);
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar perfiles inactivos
    |--------------------------------------------------------------------------
    */

    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where('estudiantes.activo', false);
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes efectivamente habilitados
    |--------------------------------------------------------------------------
    */

    public function scopeHabilitados(Builder $query): Builder
    {
        return $query
            ->activos()
            ->whereHas('user', function (Builder $query) {

                $query->activos()
                    ->conRol('estudiante');

            });
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes por nivel de español
    |--------------------------------------------------------------------------
    */

    public function scopePorNivel(
        Builder $query,
        string $nivel
    ): Builder {
        return $query->where(
            'estudiantes.nivel_espanol',
            $nivel
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes sin nivel asignado
    |--------------------------------------------------------------------------
    */

    public function scopeSinNivel(Builder $query): Builder
    {
        return $query->whereNull(
            'estudiantes.nivel_espanol'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes con créditos disponibles
    |--------------------------------------------------------------------------
    */

    public function scopeConCreditosDisponibles(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'creditosDisponibles'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes con membresía vigente
    |--------------------------------------------------------------------------
    */

    public function scopeConMembresiaVigente(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'periodosMembresiasVigentes'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes con grupo asignado
    |--------------------------------------------------------------------------
    */

    public function scopeConGrupo(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'grupoVigente'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes sin grupo asignado
    |--------------------------------------------------------------------------
    */

    public function scopeSinGrupo(
        Builder $query
    ): Builder {
        return $query->whereDoesntHave(
            'grupoVigente'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes en período de gracia grupal
    |--------------------------------------------------------------------------
    */

    public function scopeEnGraciaGrupal(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'grupoVigente',
            fn (Builder $pertenencia) => $pertenencia
                ->enGracia()
        );
    }
}