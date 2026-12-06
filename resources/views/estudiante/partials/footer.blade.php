
{{-- ======================================================
     FUERTE Y CLARO
     Pie de página del panel del estudiante
     ====================================================== --}}

<footer class="estudiante-footer">

    {{-- ==================================================
         IDENTIDAD Y DERECHOS RESERVADOS
         ================================================== --}}

    <div class="d-flex flex-column gap-1">

        <span>

            &copy; {{ now()->year }}

            <span class="fw-semibold">
                {{ config('app.name', 'Fuerte y Claro') }}
            </span>

            <span class="mx-1">·</span>

            {{ __('estudiante.footer.all_rights_reserved') }}

        </span>

        <span>

            {{ __('estudiante.footer.student_space') }}

        </span>

    </div>


    {{-- ==================================================
         ENLACES DEL PIE DE PÁGINA
         ================================================== --}}

    <nav
        class="d-flex align-items-center justify-content-center flex-wrap gap-3"
        aria-label="{{ __('estudiante.footer.website') }}"
    >

        {{-- Sitio web público --}}

        <a href="{{ route('home') }}">

            {{ __('estudiante.footer.website') }}

        </a>


        {{-- Contacto --}}

        <a href="{{ route('home') }}#contacto">

            {{ __('estudiante.footer.contact') }}

        </a>


        {{-- Términos y condiciones --}}

        @if (\Illuminate\Support\Facades\Route::has('terms'))

            <a href="{{ route('terms') }}">

                {{ __('estudiante.footer.terms') }}

            </a>

        @endif


        {{-- Política de privacidad --}}

        @if (\Illuminate\Support\Facades\Route::has('privacy'))

            <a href="{{ route('privacy') }}">

                {{ __('estudiante.footer.privacy') }}

            </a>

        @endif

    </nav>

</footer>
