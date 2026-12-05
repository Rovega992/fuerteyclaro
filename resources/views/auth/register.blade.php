@extends('layouts.guest')

@section('title', __('auth.register'))

@section('content')

    {{-- Encabezado del formulario --}}

    <div class="auth-form-header">

        <h1 class="auth-form-title">
            {{ __('auth.register_title') }}
        </h1>

        <p class="auth-form-subtitle">
            {{ __('auth.register_subtitle') }}
        </p>

    </div>


    {{-- Formulario de registro --}}

    <form
        method="POST"
        action="{{ route('register.store') }}"
        class="auth-form"
    >

        @csrf


        {{-- Nombre completo --}}

        <div class="auth-form-group">

            <label for="name" class="form-label">
                {{ __('auth.name') }}
            </label>

            <input
                type="text"
                name="name"
                id="name"
                class="form-control @error('name') is-invalid @enderror"
                value="{{ old('name') }}"
                placeholder="{{ __('auth.name_placeholder') }}"
                autocomplete="name"
                maxlength="255"
                required
                autofocus
            >

            @error('name')

                <div class="invalid-feedback">
                    {{ $message }}
                </div>

            @enderror

        </div>


        {{-- Correo electrónico --}}

        <div class="auth-form-group">

            <label for="email" class="form-label">
                {{ __('auth.email') }}
            </label>

            <input
                type="email"
                name="email"
                id="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email') }}"
                placeholder="{{ __('auth.email_placeholder') }}"
                autocomplete="email"
                maxlength="255"
                required
            >

            @error('email')

                <div class="invalid-feedback">
                    {{ $message }}
                </div>

            @enderror

        </div>


        {{-- Contraseña --}}

        <div class="auth-form-group">

            <label for="password" class="form-label">
                {{ __('auth.password_label') }}
            </label>

            <div class="auth-password-wrapper">

                <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="{{ __('auth.password_placeholder') }}"
                    autocomplete="new-password"
                    minlength="12"
                    maxlength="72"
                    aria-describedby="passwordHelp"
                    required
                >

                <button
                    type="button"
                    class="auth-password-toggle"
                    id="togglePassword"
                    aria-controls="password"
                    aria-pressed="false"
                    aria-label="{{ __('auth.show_password') }}"
                    title="{{ __('auth.show_password') }}"
                    data-show-label="{{ __('auth.show_password') }}"
                    data-hide-label="{{ __('auth.hide_password') }}"
                    hidden
                >

                    {{-- Mostrar contraseña --}}

                    <svg
                        id="passwordEyeOpen"
                        xmlns="http://www.w3.org/2000/svg"
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>


                    {{-- Ocultar contraseña --}}

                    <svg
                        id="passwordEyeClosed"
                        class="d-none"
                        xmlns="http://www.w3.org/2000/svg"
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="m3 3 18 18"/>
                        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                        <path d="M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-2.2 3.2"/>
                        <path d="M6.6 6.6C3.6 8.5 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6"/>
                    </svg>

                </button>

            </div>

            @error('password')

                <div class="invalid-feedback d-block">
                    {{ $message }}
                </div>

            @enderror

            <div class="form-text" id="passwordHelp">
                {{ __('auth.password_help') }}
            </div>

        </div>


        {{-- Confirmación de contraseña --}}

        <div class="auth-form-group">

            <label
                for="password_confirmation"
                class="form-label"
            >
                {{ __('auth.password_confirmation') }}
            </label>

            <div class="auth-password-wrapper">

                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    class="form-control @error('password_confirmation') is-invalid @enderror"
                    placeholder="{{ __('auth.password_confirmation_placeholder') }}"
                    autocomplete="new-password"
                    minlength="12"
                    maxlength="72"
                    required
                >

                <button
                    type="button"
                    class="auth-password-toggle"
                    id="togglePasswordConfirmation"
                    aria-controls="password_confirmation"
                    aria-pressed="false"
                    aria-label="{{ __('auth.show_password') }}"
                    title="{{ __('auth.show_password') }}"
                    data-show-label="{{ __('auth.show_password') }}"
                    data-hide-label="{{ __('auth.hide_password') }}"
                    hidden
                >

                    <svg
                        id="passwordConfirmationEyeOpen"
                        xmlns="http://www.w3.org/2000/svg"
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>

                    <svg
                        id="passwordConfirmationEyeClosed"
                        class="d-none"
                        xmlns="http://www.w3.org/2000/svg"
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="m3 3 18 18"/>
                        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                        <path d="M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-2.2 3.2"/>
                        <path d="M6.6 6.6C3.6 8.5 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6"/>
                    </svg>

                </button>

            </div>

            @error('password_confirmation')

                <div class="invalid-feedback d-block">
                    {{ $message }}
                </div>

            @enderror

        </div>


        {{-- Términos y condiciones --}}

        <div class="auth-form-group">

            <div class="form-check">

                <input
                    type="checkbox"
                    name="terms"
                    id="terms"
                    value="1"
                    class="form-check-input @error('terms') is-invalid @enderror"
                    @checked(old('terms'))
                    required
                >

                <label
                    for="terms"
                    class="form-check-label"
                >

                    {{ __('auth.terms_accept_prefix') }}

                    @if(Route::has('terms'))

                        <a
                            href="{{ route('terms') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            {{ __('auth.terms') }}
                        </a>

                    @else

                        <span class="fw-semibold">
                            {{ __('auth.terms') }}
                        </span>

                    @endif

                    {{ __('auth.terms_accept_connector') }}

                    @if(Route::has('privacy'))

                        <a
                            href="{{ route('privacy') }}"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            {{ __('auth.privacy_policy') }}
                        </a>

                    @else

                        <span class="fw-semibold">
                            {{ __('auth.privacy_policy') }}
                        </span>

                    @endif

                    .

                </label>

                @error('terms')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>


        {{-- Botón de registro --}}

        <button
            type="submit"
            class="btn btn-primary auth-submit"
        >

            <span>
                {{ __('auth.register_button') }}
            </span>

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
                <path d="M5 12h14"/>
                <path d="m12 5 7 7-7 7"/>
            </svg>

        </button>


        {{-- Información sobre el registro gratuito --}}

        <div class="form-text text-center mt-3">

            {{ __('auth.registration_no_payment') }}

        </div>

    </form>


    {{-- Acceso para usuarios registrados --}}

    <div class="auth-secondary-actions">

        <p class="mb-0">

            {{ __('auth.already_registered') }}

            <a
                href="{{ route('login') }}"
                class="fw-semibold"
            >
                {{ __('auth.register_login_link') }}
            </a>

        </p>

    </div>

@endsection


@push('scripts')

    <script
        src="{{ asset('js/auth.js') }}"
        defer
    ></script>

@endpush