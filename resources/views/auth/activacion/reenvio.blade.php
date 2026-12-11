@extends('layouts.guest')

@section('title', __('activacion.reenvio.page_title'))

@section('content')
    <div class="auth-form-header">
        <h1 class="auth-form-title">{{ __('activacion.reenvio.title') }}</h1>
        <p class="auth-form-subtitle">{{ __('activacion.reenvio.subtitle') }}</p>
    </div>

    @if (!session('success'))
        @if ($reenvioHabilitado)
            <p class="auth-form-subtitle mb-4">{{ __('activacion.reenvio.description') }}</p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('activacion.reenviar') }}" class="auth-form" id="formReenvioActivacion">
                @csrf
                <div class="auth-form-group">
                    <label for="email" class="form-label">{{ __('activacion.reenvio.email') }}</label>
                    <input type="email" id="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}"
                           placeholder="{{ __('activacion.reenvio.email_placeholder') }}"
                           autocomplete="email" autocapitalize="none" spellcheck="false"
                           maxlength="255" aria-describedby="emailHelp" required>
                    <div id="emailHelp" class="form-text">{{ __('activacion.reenvio.email_help') }}</div>
                </div>
                <button type="submit" class="btn btn-primary auth-submit" id="btnReenviarActivacion">
                    <span id="textoReenviarActivacion">{{ __('activacion.reenvio.submit') }}</span>
                    <span id="spinnerReenviarActivacion" class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                </button>
            </form>
        @else
            <div class="alert alert-info" role="status">
                <h2 class="h5">{{ __('activacion.reenvio.disabled_title') }}</h2>
                <p class="mb-0">{{ __('activacion.reenvio.disabled_description') }}</p>
            </div>
            <a href="{{ url('/') }}#contacto" class="btn btn-primary auth-submit">{{ __('activacion.general.contactar') }}</a>
        @endif
    @endif

    <p class="auth-form-subtitle small mt-4">{{ __('activacion.reenvio.purchase_notice') }}</p>
    <div class="auth-secondary-actions">
        <span>{{ __('activacion.reenvio.already_activated') }}</span>
        <a href="{{ route('login') }}">{{ __('activacion.reenvio.login') }}</a>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('formReenvioActivacion');
        if (!form) return;
        const button = document.getElementById('btnReenviarActivacion');
        const text = document.getElementById('textoReenviarActivacion');
        const spinner = document.getElementById('spinnerReenviarActivacion');
        const original = text.textContent;
        let sending = false;
        form.addEventListener('submit', function (event) {
            if (sending) { event.preventDefault(); return; }
            sending = true;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            text.textContent = @json(__('activacion.reenvio.submitting'));
            spinner.classList.remove('d-none');
        });
        window.addEventListener('pageshow', function () {
            sending = false;
            button.disabled = false;
            button.removeAttribute('aria-busy');
            text.textContent = original;
            spinner.classList.add('d-none');
        });
    });
</script>
@endpush
    