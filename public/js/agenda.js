/*
|--------------------------------------------------------------------------
| FUERTE Y CLARO — AGENDA ACADÉMICA
|--------------------------------------------------------------------------
*/

document.addEventListener('DOMContentLoaded', function () {

    'use strict';

    const contenedor = document.getElementById('agenda-academica');

    if (!contenedor) {
        return;
    }

    const elementoCalendario = document.getElementById('agenda-calendario');

    const urlEventos = contenedor.dataset.eventosUrl;
    const zonaHoraria = contenedor.dataset.zonaHoraria;

    const filtroModalidad = document.getElementById('agenda-modalidad');
    const filtroEstado = document.getElementById('agenda-estado');

    const mostrarDisponibilidades = document.getElementById(
        'agenda-mostrar-disponibilidades'
    );

    const mostrarBloqueos = document.getElementById(
        'agenda-mostrar-bloqueos'
    );

    const botonActualizar = document.getElementById('agenda-actualizar');

    const botonLimpiar = document.getElementById(
        'agenda-limpiar-filtros'
    );

    const indicadorCarga = document.getElementById('agenda-cargando');
    const indicadorError = document.getElementById('agenda-error');

    const elementoModal = document.getElementById('agenda-detalle-modal');

    const modalDetalle = bootstrap.Modal.getOrCreateInstance(
        elementoModal
    );

    let eventosOriginales = [];

    let periodoCargado = null;

    let solicitudActual = 0;


    /*
    |--------------------------------------------------------------------------
    | FUNCIONES AUXILIARES
    |--------------------------------------------------------------------------
    */

    function obtenerElemento(id) {

        return document.getElementById(id);

    }


    function establecerTexto(id, valor) {

        const elemento = obtenerElemento(id);

        if (elemento) {

            elemento.textContent = valor ?? '—';

        }

    }


    function mostrarElemento(id, mostrar = true) {

        const elemento = obtenerElemento(id);

        if (elemento) {

            elemento.classList.toggle('d-none', !mostrar);

        }

    }


    function nombreTipo(tipo) {

        const nombres = {

            individual: 'Encuentro individual',

            grupal: 'Encuentro grupal',

            recuperatorio: 'Recuperatorio',

            bloqueo: 'Bloqueo de agenda',

            disponibilidad: 'Disponibilidad',

        };

        return nombres[tipo] ?? tipo;

    }


    /*
    |--------------------------------------------------------------------------
    | HORA ACTUAL EN LA ZONA ACADÉMICA
    |--------------------------------------------------------------------------
    |
    | El servidor entrega fechas locales sin desplazamiento UTC.
    | FullCalendar utiliza UTC como representación de esas horas
    | locales, independientemente de la zona del navegador.
    |
    */

    function obtenerAhoraAcademico() {

        const formateador = new Intl.DateTimeFormat('en-GB', {

            timeZone: zonaHoraria,

            year: 'numeric',

            month: '2-digit',

            day: '2-digit',

            hour: '2-digit',

            minute: '2-digit',

            second: '2-digit',

            hourCycle: 'h23',

        });

        const partes = {};

        formateador.formatToParts(new Date()).forEach(function (parte) {

            if (parte.type !== 'literal') {

                partes[parte.type] = parte.value;

            }

        });

        return new Date(Date.UTC(

            Number(partes.year),

            Number(partes.month) - 1,

            Number(partes.day),

            Number(partes.hour),

            Number(partes.minute),

            Number(partes.second)

        ));

    }


    /*
    |--------------------------------------------------------------------------
    | FORMATEAR FECHAS
    |--------------------------------------------------------------------------
    */

    function formatearFecha(fecha) {

        if (!fecha) {

            return '—';

        }

        return new Intl.DateTimeFormat('es-AR', {

            timeZone: 'UTC',

            weekday: 'long',

            day: '2-digit',

            month: 'long',

            year: 'numeric',

        }).format(fecha);

    }


    function formatearHora(fecha) {

        if (!fecha) {

            return '—';

        }

        return new Intl.DateTimeFormat('es-AR', {

            timeZone: 'UTC',

            hour: '2-digit',

            minute: '2-digit',

            hourCycle: 'h23',

        }).format(fecha);

    }


    function mismaFecha(inicio, fin) {

        if (!inicio || !fin) {

            return false;

        }

        return inicio.toISOString().slice(0, 10)
            === fin.toISOString().slice(0, 10);

    }


    /*
    |--------------------------------------------------------------------------
    | FILTRAR EVENTOS
    |--------------------------------------------------------------------------
    */

    function filtrarEventos(eventos) {

        const modalidad = filtroModalidad.value;

        const estado = filtroEstado.value;

        return eventos.filter(function (evento) {

            const propiedades = evento.extendedProps ?? {};

            const tipo = propiedades.tipo;

            /*
            | Bloqueos
            */

            if (tipo === 'bloqueo') {

                return mostrarBloqueos.checked;

            }

            /*
            | Disponibilidades
            */

            if (tipo === 'disponibilidad') {

                if (!mostrarDisponibilidades.checked) {

                    return false;

                }

                if (modalidad === 'recuperatorio') {

                    return false;

                }

                return !modalidad
                    || propiedades.modalidad === modalidad;

            }

            /*
            | Encuentros
            */

            if (modalidad && tipo !== modalidad) {

                return false;

            }

            if (estado && propiedades.estado_visual !== estado) {

                return false;

            }

            return true;

        });

    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR EVENTOS AL SERVIDOR
    |--------------------------------------------------------------------------
    */

    async function cargarEventos(

        informacion,

        callbackExito,

        callbackError

    ) {

        const numeroSolicitud = ++solicitudActual;

        const periodo = informacion.startStr
            + '|'
            + informacion.endStr;

        indicadorError.classList.add('d-none');

        /*
        | Reutilizar los datos cuando solo cambian los filtros.
        */

        if (periodoCargado === periodo) {

            callbackExito(

                filtrarEventos(eventosOriginales)

            );

            return;

        }

        try {

            const url = new URL(

                urlEventos,

                window.location.origin

            );

            url.searchParams.set(

                'start',

                informacion.startStr

            );

            url.searchParams.set(

                'end',

                informacion.endStr

            );

            const respuesta = await fetch(url.toString(), {

                method: 'GET',

                credentials: 'same-origin',

                cache: 'no-store',

                headers: {

                    'Accept': 'application/json',

                    'X-Requested-With': 'XMLHttpRequest',

                },

            });

            if (!respuesta.ok) {

                throw new Error(

                    'Error HTTP ' + respuesta.status

                );

            }

            const eventos = await respuesta.json();

            if (!Array.isArray(eventos)) {

                throw new Error(

                    'La respuesta de la agenda no es válida.'

                );

            }

            if (numeroSolicitud !== solicitudActual) {

                callbackExito([]);

                return;

            }

            eventosOriginales = eventos;

            periodoCargado = periodo;

            callbackExito(

                filtrarEventos(eventosOriginales)

            );

        } catch (error) {

            if (numeroSolicitud === solicitudActual) {

                indicadorError.classList.remove('d-none');

                console.error(

                    'Error al cargar la agenda:',

                    error

                );

            }

            callbackError(error);

        }

    }


    /*
    |--------------------------------------------------------------------------
    | CONFIGURAR ENLACES DEL MODAL
    |--------------------------------------------------------------------------
    */

    function configurarEnlace(id, url, soloInterno = false) {

        const elemento = obtenerElemento(id);

        elemento.removeAttribute('href');

        elemento.classList.add('d-none');

        if (!url) {

            return;

        }

        try {

            const enlace = new URL(

                url,

                window.location.origin

            );

            if (!['http:', 'https:'].includes(enlace.protocol)) {

                return;

            }

            if (
                soloInterno
                && enlace.origin !== window.location.origin
            ) {

                return;

            }

            elemento.href = enlace.href;

            elemento.classList.remove('d-none');

        } catch (error) {

            console.warn('Enlace no válido:', url);

        }

    }


    /*
    |--------------------------------------------------------------------------
    | MODAL DE DETALLE
    |--------------------------------------------------------------------------
    */

    function mostrarDetalle(evento) {

        const propiedades = evento.extendedProps;

        const tipo = propiedades.tipo;

        const esBloqueo = tipo === 'bloqueo';

        if (tipo === 'disponibilidad') {

            return;

        }

        establecerTexto(

            'agenda-detalle-titulo',

            evento.title

        );

        establecerTexto(

            'agenda-detalle-subtitulo',

            esBloqueo

                ? 'Bloqueo de agenda académica'

                : 'Información del encuentro'

        );

        establecerTexto(

            'agenda-detalle-tipo',

            nombreTipo(tipo)

        );

        establecerTexto(

            'agenda-detalle-estado',

            esBloqueo

                ? 'Activo'

                : propiedades.estado_nombre

        );

        const etiquetaTipo = obtenerElemento(

            'agenda-detalle-tipo'

        );

        etiquetaTipo.className = 'badge';

        etiquetaTipo.style.backgroundColor = evento.backgroundColor;

        etiquetaTipo.style.color = evento.textColor || '#FFFFFF';

        const etiquetaEstado = obtenerElemento(

            'agenda-detalle-estado'

        );

        const clasesEstado = {

            programado: 'text-bg-primary',

            en_curso: 'text-bg-success',

            pendiente_finalizacion: 'text-bg-warning',

            realizado: 'text-bg-success',

            cancelado: 'text-bg-danger',

            reprogramado: 'text-bg-info',

            no_realizado: 'text-bg-warning',

        };

        etiquetaEstado.className = 'badge ' + (

            esBloqueo

                ? 'text-bg-secondary'

                : clasesEstado[propiedades.estado_visual]

                    ?? 'text-bg-secondary'

        );


        /*
        | Fecha y horario
        */

        let textoFecha = formatearFecha(evento.start);

        let textoHorario = '';

        if (evento.allDay) {

            textoHorario = 'Día completo';

            if (evento.end) {

                const ultimoDia = new Date(

                    evento.end.getTime() - 86400000

                );

                if (!mismaFecha(evento.start, ultimoDia)) {

                    textoFecha += ' — '
                        + formatearFecha(ultimoDia);

                    textoHorario = 'Días completos';

                }

            }

        } else {

            textoHorario = formatearHora(evento.start)

                + ' — '

                + formatearHora(evento.end);

            if (
                evento.end
                && !mismaFecha(evento.start, evento.end)
            ) {

                textoFecha += ' — '
                    + formatearFecha(evento.end);

            }

        }

        establecerTexto(

            'agenda-detalle-fecha',

            textoFecha

        );

        establecerTexto(

            'agenda-detalle-horario',

            textoHorario

        );


        /*
        | Información académica
        */

        mostrarElemento(

            'agenda-detalle-duracion-contenedor',

            !esBloqueo

        );

        mostrarElemento(

            'agenda-detalle-descanso-contenedor',

            !esBloqueo

        );

        mostrarElemento(

            'agenda-detalle-grupo-contenedor',

            !esBloqueo && Boolean(propiedades.grupo_nombre)

        );

        mostrarElemento(

            'agenda-detalle-participantes-contenedor',

            !esBloqueo

        );

        establecerTexto(

            'agenda-detalle-duracion',

            (propiedades.duracion_minutos ?? 0) + ' minutos'

        );

        establecerTexto(

            'agenda-detalle-descanso',

            (propiedades.descanso_minutos ?? 0) + ' minutos'

        );

        establecerTexto(

            'agenda-detalle-grupo',

            propiedades.grupo_nombre

        );

        establecerTexto(

            'agenda-detalle-participantes',

            propiedades.participantes ?? 0

        );

        establecerTexto(

            'agenda-detalle-zona',

            propiedades.zona_horaria ?? zonaHoraria

        );


        /*
        | Descripción y observaciones
        */

        const descripcion = esBloqueo

            ? propiedades.motivo

            : propiedades.descripcion;

        mostrarElemento(

            'agenda-detalle-descripcion-contenedor',

            Boolean(descripcion)

        );

        establecerTexto(

            'agenda-detalle-descripcion',

            descripcion

        );

        mostrarElemento(

            'agenda-detalle-observaciones-contenedor',

            Boolean(propiedades.observaciones)

        );

        establecerTexto(

            'agenda-detalle-observaciones',

            propiedades.observaciones

        );


        /*
        | Enlaces
        */

        configurarEnlace(

            'agenda-detalle-reunion',

            esBloqueo

                ? null

                : propiedades.enlace_reunion

        );

        configurarEnlace(

            'agenda-detalle-enlace',

            propiedades.url_detalle,

            true

        );

        modalDetalle.show();

    }


    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE FULLCALENDAR
    |--------------------------------------------------------------------------
    */

    if (typeof FullCalendar === 'undefined') {

        indicadorCarga.classList.add('d-none');

        indicadorError.classList.remove('d-none');

        indicadorError.textContent =

            'No fue posible inicializar FullCalendar.';

        return;

    }

    const calendario = new FullCalendar.Calendar(

        elementoCalendario,

        {

            locale: 'es',

            timeZone: 'UTC',

            now: obtenerAhoraAcademico,

            initialDate: obtenerAhoraAcademico(),

            initialView: 'timeGridWeek',

            firstDay: 1,

            weekends: true,

            nowIndicator: true,

            editable: false,

            selectable: false,

            eventStartEditable: false,

            eventDurationEditable: false,

            allDaySlot: true,

            allDayText: 'Todo el día',

            height: 780,

            expandRows: true,

            stickyHeaderDates: true,

            handleWindowResize: true,

            slotMinTime: '00:00:00',

            slotMaxTime: '24:00:00',

            scrollTime: '07:00:00',

            scrollTimeReset: false,

            slotDuration: '00:30:00',

            slotLabelInterval: '01:00:00',

            displayEventTime: true,

            displayEventEnd: true,

            dayMaxEvents: 4,

            eventDisplay: 'block',

            lazyFetching: false,

            headerToolbar: {

                left: 'prev,next today',

                center: 'title',

                right: 'dayGridMonth,timeGridWeek,timeGridDay',

            },

            buttonText: {

                today: 'Hoy',

                month: 'Mes',

                week: 'Semana',

                day: 'Día',

            },

            slotLabelFormat: {

                hour: '2-digit',

                minute: '2-digit',

                hour12: false,

            },

            eventTimeFormat: {

                hour: '2-digit',

                minute: '2-digit',

                hour12: false,

            },

            views: {

                timeGridWeek: {

                    dayHeaderFormat: {

                        weekday: 'short',

                        day: 'numeric',

                        month: 'numeric',

                    },

                },

                timeGridDay: {

                    dayHeaderFormat: {

                        weekday: 'long',

                        day: 'numeric',

                        month: 'long',

                    },

                },

            },


            /*
            | Origen de eventos
            */

            events: cargarEventos,


            /*
            | Indicador de carga
            */

            loading: function (cargando) {

                indicadorCarga.classList.toggle(

                    'd-none',

                    !cargando

                );

                botonActualizar.disabled = cargando;

            },


            /*
            | Seleccionar encuentro o bloqueo
            */

            eventClick: function (informacion) {

                informacion.jsEvent.preventDefault();

                mostrarDetalle(informacion.event);

            },


            /*
            | Información emergente
            */

            eventDidMount: function (informacion) {

                const evento = informacion.event;

                const propiedades = evento.extendedProps;

                const lineas = [

                    evento.title,

                ];

                if (!evento.allDay) {

                    lineas.push(

                        formatearHora(evento.start)

                        + ' — '

                        + formatearHora(evento.end)

                    );

                }

                if (propiedades.estado_nombre) {

                    lineas.push(

                        propiedades.estado_nombre

                    );

                }

                if (propiedades.grupo_nombre) {

                    lineas.push(

                        'Grupo: ' + propiedades.grupo_nombre

                    );

                }

                if (
                    propiedades.participantes !== undefined
                ) {

                    lineas.push(

                        'Participantes: '
                            + propiedades.participantes

                    );

                }

                informacion.el.title = lineas.join('\n');

            },

        }

    );


    /*
    |--------------------------------------------------------------------------
    | FILTROS
    |--------------------------------------------------------------------------
    */

    function aplicarFiltros() {

        calendario.refetchEvents();

    }

    filtroModalidad.addEventListener(

        'change',

        aplicarFiltros

    );

    filtroEstado.addEventListener(

        'change',

        aplicarFiltros

    );

    mostrarDisponibilidades.addEventListener(

        'change',

        aplicarFiltros

    );

    mostrarBloqueos.addEventListener(

        'change',

        aplicarFiltros

    );


    /*
    |--------------------------------------------------------------------------
    | LIMPIAR FILTROS
    |--------------------------------------------------------------------------
    */

    botonLimpiar.addEventListener('click', function () {

        filtroModalidad.value = '';

        filtroEstado.value = '';

        mostrarDisponibilidades.checked = true;

        mostrarBloqueos.checked = true;

        aplicarFiltros();

    });


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR CALENDARIO
    |--------------------------------------------------------------------------
    */

    botonActualizar.addEventListener('click', function () {

        periodoCargado = null;

        eventosOriginales = [];

        calendario.refetchEvents();

    });


    /*
    |--------------------------------------------------------------------------
    | INICIALIZAR CALENDARIO
    |--------------------------------------------------------------------------
    */

    calendario.render();

});