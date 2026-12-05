@extends('layouts.guest')

@section('title', __('auth.login'))

@section('content')

    {{-- ==============================================================
         ENCABEZADO
         ============================================================== --}}

    <div class="auth-form-header">

        <h1 class="auth-form-title">

            {{ __('auth.login_title') }}

        </h1>

        <p class="auth-form-subtitle">

            {{ __('auth.login_subtitle') }}

        </p>

    </div>


    {{-- ==============================================================
         FORMULARIO DE INICIO DE SESIÓN
         ============================================================== --}}

    <form method="POST"
          action="{{ route('login.store') }}"
          class="auth-form">

        @csrf


        {{-- Correo electrónico --}}

        <div class="auth-form-group">

            <label for="email" class="form-label">

                {{ __('auth.email') }}

            </label>

            <input type="email"
                   id="email"
                   name="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}"
                   placeholder="{{ __('auth.email_placeholder') }}"
                   autocomplete="email"
                   autocapitalize="none"
                   spellcheck="false"
                   maxlength="255"
                   required
                   autofocus
                   @error('email')
                       aria-invalid="true"
                       aria-describedby="email-error"
                   @enderror>

            @error('email')

                <div class="invalid-feedback" id="email-error">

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

                <input type="password"
                       id="password"
                       name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="{{ __('auth.password_placeholder') }}"
                       autocomplete="current-password"
                       required
                       @error('password')
                           aria-invalid="true"
                           aria-describedby="password-error"
                       @enderror>


                {{-- Mostrar u ocultar contraseña --}}

                <button type="button"
                        class="auth-password-toggle"
                        id="togglePassword"
                        aria-controls="password"
                        aria-pressed="false"
                        aria-label="{{ __('auth.show_password') }}"
                        title="{{ __('auth.show_password') }}"
                        data-show-label="{{ __('auth.show_password') }}"
                        data-hide-label="{{ __('auth.hide_password') }}"
                        hidden>

                    {{-- Icono: mostrar contraseña --}}

                    <svg id="passwordEyeOpen"
                         xmlns="http://www.w3.org/2000/svg"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>

                        <circle cx="12" cy="12" r="3"/>

                    </svg>


                    {{-- Icono: ocultar contraseña --}}

                    <svg id="passwordEyeClosed"
                         class="d-none"
                         xmlns="http://www.w3.org/2000/svg"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M3 3l18 18"/>

                        <path d="M10.6 10.7a2 2 0 002.7 2.7"/>

                        <path d="M9.9 5.2A11 11 0 0112 5c6.5 0 10 7 10 7a16 16 0 01-2.5 3.4"/>

                        <path d="M6.3 6.3C3.5 8.4 2 12 2 12s3.5 7 10 7a10 10 0 005.7-1.7"/>

                    </svg>

                </button>

            </div>

            @error('password')

                <div class="invalid-feedback d-block"
                     id="password-error">

                    {{ $message }}

                </div>

            @enderror

        </div>


        {{-- ==============================================================
             OPCIONES DE AUTENTICACIÓN
             ============================================================== --}}

        <div class="auth-form-options">

            {{-- Recordar sesión --}}

            <div class="form-check">

                <input type="checkbox"
                       class="form-check-input"
                       id="remember"
                       name="remember"
                       value="1"
                       @checked(old('remember'))>

                <label class="form-check-label"
                       for="remember">

                    {{ __('auth.remember') }}

                </label>

            </div>


            {{-- Recuperar contraseña --}}

            @if(\Illuminate\Support\Facades\Route::has('password.request'))

                <a href="{{ route('password.request') }}"
                   class="auth-forgot-link">

                    {{ __('auth.forgot_password') }}

                </a>

            @endif

        </div>

        @error('remember')

            <div class="alert alert-danger" role="alert">

                {{ $message }}

            </div>

        @enderror


        {{-- ==============================================================
             BOTÓN DE INGRESO
             ============================================================== --}}

        <button type="submit"
                class="btn btn-primary auth-submit">

            <span>

                {{ __('auth.login_button') }}

            </span>

            <svg xmlns="http://www.w3.org/2000/svg"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.5"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="M5 12h14"/>

                <path d="M12 5l7 7-7 7"/>

            </svg>

        </button>

    </form>


    {{-- ==============================================================
         REGISTRO DE ESTUDIANTES
         ============================================================== --}}

    @if(\Illuminate\Support\Facades\Route::has('register'))

        <div class="auth-secondary-actions">

            <span>

                {{ __('auth.no_account') }}

            </span>

            <a href="{{ route('register') }}">

                {{ __('auth.create_account') }}

            </a>

        </div>

    @endif

@endsection


{{-- ==============================================================
     JAVASCRIPT DE AUTENTICACIÓN
     ============================================================== --}}

@push('scripts')

    <script src="{{ asset('js/auth.js') }}" defer></script>

@endpush
