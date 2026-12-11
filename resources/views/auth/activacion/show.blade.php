@extends('layouts.guest')

@section('title', __('activacion.show.page_title'))

@section('content')
    <div class="auth-form-header">
        <h1 class="auth-form-title">{{ __('activacion.show.title') }}</h1>
        <p class="auth-form-subtitle">{{ __('activacion.show.subtitle') }}</p>
    </div>

    <div class="alert alert-success" role="status">
        {{ __('activacion.show.payment_confirmed') }}
    </div>

    <p class="auth-form-subtitle mb-4">{{ __('activacion.show.description') }}</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('activacion.activar', ['activacion' => $activacion->uuid]) }}" class="auth-form" id="formActivacion">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        @foreach (['password', 'password_confirmation'] as $campo)
            <div class="auth-form-group">
                <label for="{{ $campo }}" class="form-label">{{ __('activacion.show.' . $campo) }}</label>
                <div class="auth-password-wrapper">
                    <input type="password" id="{{ $campo }}" name="{{ $campo }}"
                           class="form-control @error($campo) is-invalid @enderror"
                           placeholder="{{ __('activacion.show.' . $campo . '_placeholder') }}"
                           autocomplete="new-password" minlength="{{ $passwordMinimo }}"
                           maxlength="{{ $passwordMaximo }}" required
                           @if ($campo === 'password') aria-describedby="passwordHelp" @endif
                           @error($campo) aria-invalid="true" @enderror>
                    <button type="button" class="auth-password-toggle d-none"
                            data-password-target="{{ $campo }}" aria-controls="{{ $campo }}"
                            aria-pressed="false" aria-label="{{ __('activacion.show.show_password') }}">
                        <svg data-eye-open xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg data-eye-closed class="d-none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 002.7 2.7"/><path d="M9.9 5.2A11 11 0 0112 5c6.5 0 10 7 10 7a16 16 0 01-2.5 3.4"/><path d="M6.3 6.3C3.5 8.4 2 12 2 12s3.5 7 10 7a10 10 0 005.7-1.7"/>
                        </svg>
                    </button>
                </div>
                @if ($campo === 'password')
                    <div class="form-text" id="passwordHelp">{{ __('activacion.show.password_help', ['min' => $passwordMinimo, 'max' => $passwordMaximo]) }}</div>
                @endif
            </div>
        @endforeach

        <p class="auth-form-subtitle small mb-4">{{ __('activacion.show.password_recommendation') }}</p>
        <button type="submit" class="btn btn-primary auth-submit" id="btnActivarCuenta">
            <span id="textoActivarCuenta">{{ __('activacion.show.submit') }}</span>
            <svg id="flechaActivarCuenta" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5l7 7-7 7"/></svg>
            <span id="spinnerActivarCuenta" class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
        </button>
    </form>

    <div class="mt-3">
        <p class="auth-form-subtitle small mb-2">{{ __('activacion.show.expiration_notice') }}</p>
        <p class="auth-form-subtitle small">{{ __('activacion.show.security_notice') }}</p>
    </div>
    <div class="auth-secondary-actions">
        <span>{{ __('activacion.show.need_help') }}</span>
        <a href="{{ route('activacion.reenvio') }}">{{ __('activacion.show.request_new_link') }}</a>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('formActivacion');
        const password = document.getElementById('password');
        const confirmation = document.getElementById('password_confirmation');
        const button = document.getElementById('btnActivarCuenta');
        const text = document.getElementById('textoActivarCuenta');
        const spinner = document.getElementById('spinnerActivarCuenta');
        const arrow = document.getElementById('flechaActivarCuenta');
        const showLabel = @json(__('activacion.show.show_password'));
        const hideLabel = @json(__('activacion.show.hide_password'));
        const submitting = @json(__('activacion.show.submitting'));
        const original = @json(__('activacion.show.submit'));
        const mismatch = @json(app()->getLocale() === 'en' ? 'The passwords do not match.' : 'Las contraseñas no coinciden.');
        let sending = false;

        document.querySelectorAll('[data-password-target]').forEach(function (toggle) {
            toggle.classList.remove('d-none');
            toggle.addEventListener('click', function () {
                const field = document.getElementById(toggle.dataset.passwordTarget);
                const show = field.type === 'password';
                field.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-label', show ? hideLabel : showLabel);
                toggle.setAttribute('aria-pressed', String(show));
                toggle.querySelector('[data-eye-open]').classList.toggle('d-none', show);
                toggle.querySelector('[data-eye-closed]').classList.toggle('d-none', !show);
            });
        });

        function validateMatch() {
            confirmation.setCustomValidity(confirmation.value && password.value !== confirmation.value ? mismatch : '');
        }
        password.addEventListener('input', validateMatch);
        confirmation.addEventListener('input', validateMatch);
        form.addEventListener('submit', function (event) {
            validateMatch();
            if (sending || !form.checkValidity()) {
                event.preventDefault();
                if (!sending) form.reportValidity();
                return;
            }
            sending = true;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            text.textContent = submitting;
            arrow.classList.add('d-none');
            spinner.classList.remove('d-none');
        });
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                sending = false;
                button.disabled = false;
                button.removeAttribute('aria-busy');
                text.textContent = original;
                arrow.classList.remove('d-none');
                spinner.classList.add('d-none');
            }
        });
    });
</script>
@endpush
