@extends('layouts.guest')

@section('title', __('activacion.invalida.page_title'))

@section('content')

    {{-- ENCABEZADO --}}
    <div class="auth-form-header">
        <h1 class="auth-form-title">
            {{ __('activacion.invalida.title') }}
        </h1>
        <p class="auth-form-subtitle">
            {{ __('activacion.invalida.subtitle') }}
        </p>
    </div>

    {{-- INFORMACIÓN SOBRE EL ENLACE --}}
    <p class="auth-form-subtitle mb-4">
        {{ __('activacion.invalida.description') }}
    </p>

    <div class="alert alert-info mb-4" role="note">
        {{ __('activacion.invalida.purchase_notice') }}
    </div>

    {{-- ACCIÓN PRINCIPAL --}}
    @if (config('contratacion.activacion.reenvio.habilitado', true))
        <a href="{{ route('activacion.reenvio') }}"
           class="btn btn-primary auth-submit">
            <span>{{ __('activacion.invalida.request_new_link') }}</span>
            <svg xmlns="http://www.w3.org/2000/svg"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="1.5" stroke-linecap="round"
                 stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"/>
                <path d="M12 5l7 7-7 7"/>
            </svg>
        </a>
    @else
        <a href="{{ url('/') }}#contacto"
           class="btn btn-primary auth-submit">
            {{ __('activacion.general.contactar') }}
        </a>
    @endif

    {{-- INICIO DE SESIÓN --}}
    <div class="auth-secondary-actions">
        <p class="mb-2">
            {{ __('activacion.invalida.already_activated') }}
        </p>
        <a href="{{ route('login') }}">
            {{ __('activacion.invalida.login') }}
        </a>

        {{-- CONTACTO Y ASISTENCIA --}}
        <p class="mt-4 mb-2">
            {{ __('activacion.invalida.need_help') }}
        </p>
        <a href="{{ url('/') }}#contacto">
            {{ __('activacion.general.contactar') }}
        </a>
    </div>

@endsection
