@extends('layouts.guest')

@section('title', __('auth.verify_email'))

@section('content')

    {{-- Icono de verificación --}}

    <div class="text-center mb-4">

        <div
            class="d-inline-flex align-items-center justify-content-center rounded-circle"
            style="
                width: 80px;
                height: 80px;
                background-color: var(--fc-arena);
                color: var(--fc-cafe);
            "
        >

            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="36"
                height="36"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <rect
                    x="2"
                    y="4"
                    width="20"
                    height="16"
                    rx="2"
                />

                <path d="m22 6-10 7L2 6"/>

            </svg>

        </div>

    </div>


    {{-- Encabezado --}}

    <div class="auth-form-header text-center">

        <h1 class="auth-form-title">

            {{ __('auth.verify_email_title') }}

        </h1>

        <p class="auth-form-subtitle">

            {{ __('auth.verify_email_subtitle') }}

        </p>

    </div>


    {{-- Información sobre la verificación --}}

    <div class="text-center mb-4">

        <p class="mb-3">

            {{ __('auth.verify_email_description') }}

        </p>

        <div
            class="rounded-3 p-3 mb-3"
            style="
                background-color: var(--fc-blanco);
                border: 1px solid var(--fc-borde);
                overflow-wrap: anywhere;
            "
        >

            <span
                class="fw-semibold"
                style="color: var(--fc-cafe);"
            >

                {{ auth()->user()->email }}

            </span>

        </div>

        <p class="form-text mb-0">

            {{ __('auth.verify_email_check_spam') }}

        </p>

    </div>


    {{-- Reenviar correo de verificación --}}

    <div class="text-center mb-4">

        <p class="fw-semibold mb-3">

            {{ __('auth.verify_email_not_received') }}

        </p>

        <form
            method="POST"
            action="{{ route('verification.send') }}"
            class="auth-form"
        >

            @csrf

            <button
                type="submit"
                class="btn btn-primary auth-submit"
            >

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="18"
                    height="18"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M20 11a8 8 0 1 0-2.3 5.7"/>

                    <path d="M20 4v7h-7"/>
                </svg>

                <span>

                    {{ __('auth.verify_email_resend') }}

                </span>

            </button>

        </form>

    </div>


    {{-- Continuar al panel del estudiante --}}

    <div class="mb-4">

        <a
            href="{{ route('estudiante.dashboard') }}"
            class="btn btn-outline-primary w-100"
        >

            {{ __('auth.continue_to_dashboard') }}

        </a>

    </div>


    {{-- Información sobre la habilitación comercial --}}

    <div
        class="rounded-3 p-3 mb-4"
        style="
            background-color: var(--fc-blanco);
            border: 1px solid var(--fc-borde);
        "
    >

        <div class="d-flex align-items-start gap-3">

            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="22"
                height="22"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
                class="flex-shrink-0"
                style="color: var(--fc-terracota-oscuro);"
                aria-hidden="true"
            >
                <circle cx="12" cy="12" r="10"/>

                <path d="M12 11v5"/>

                <path d="M12 8h.01"/>

            </svg>

            <p class="small mb-0">

                {{ __('auth.verify_email_required') }}

            </p>

        </div>

    </div>


    {{-- Cerrar sesión --}}

    <div class="auth-secondary-actions text-center">

        <form
            method="POST"
            action="{{ route('logout') }}"
        >

            @csrf

            <button
                type="submit"
                class="btn btn-link text-decoration-none p-0"
                style="color: var(--fc-cafe);"
            >

                {{ __('auth.logout') }}

            </button>

        </form>

    </div>

@endsection