<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivarCuentaRequest;
use App\Http\Requests\Auth\ReenviarActivacionRequest;
use App\Models\ActivacionCuenta;
use App\Models\User;
use App\Services\ActivacionCuentaService;
use App\Services\EnvioActivacionCuentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivacionCuentaController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | SERVICIOS
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private ActivacionCuentaService $activaciones,
        private EnvioActivacionCuentaService $envios
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | MOSTRAR FORMULARIO DE ACTIVACIÓN
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        ActivacionCuenta $activacion
    ): Response {

        $token = $request->query('token');

        if (
            !is_string($token)
            || !preg_match('/\A[a-f0-9]{64}\z/', $token)
        ) {

            return $this->enlaceInvalido();

        }

        try {

            $valido = $this->activaciones
                ->validarEnlace(
                    $activacion,
                    $token
                );

        } catch (Throwable $exception) {

            $this->registrarError(
                'validar_enlace',
                $exception,
                $activacion
            );

            return $this->enlaceInvalido();

        }

        if (!$valido) {

            return $this->enlaceInvalido();

        }

        /*
        |--------------------------------------------------------------------------
        | MOSTRAR FORMULARIO
        |--------------------------------------------------------------------------
        |
        | El enlace no se consume al abrir esta página.
        | La activación solamente se completa mediante
        | una solicitud POST válida.
        |
        */

        return $this->respuestaPrivada(
            'auth.activacion.show',
            [

                'activacion' => $activacion,

                'token' => $token,

                'vencimientoHoras' =>
                    $this->activaciones
                        ->getVencimientoHoras(),

                'passwordMinimo' => (int) config(
                    'contratacion.activacion.password.longitud_minima',
                    12
                ),

                'passwordMaximo' => (int) config(
                    'contratacion.activacion.password.longitud_maxima',
                    72
                ),

            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVAR CUENTA
    |--------------------------------------------------------------------------
    */

    public function activar(
        ActivarCuentaRequest $request,
        ActivacionCuenta $activacion
    ): Response|RedirectResponse {

        $datos = $request->datosActivacion();

        try {

            $usuario = $this->activaciones
                ->activar(
                    $activacion,
                    $datos['token'],
                    $datos['password']
                );

        } catch (Throwable $exception) {

            $this->registrarError(
                'activar_cuenta',
                $exception,
                $activacion
            );

            return $this->enlaceInvalido();

        }

        /*
        |--------------------------------------------------------------------------
        | RENOVAR SESIÓN
        |--------------------------------------------------------------------------
        |
        | No iniciamos sesión automáticamente.
        | El estudiante deberá ingresar utilizando
        | su correo y su nueva contraseña.
        |
        */

        $request->session()->regenerate();

        $request->session()->regenerateToken();

        /*
        |--------------------------------------------------------------------------
        | MENSAJE DE ACTIVACIÓN EXITOSA
        |--------------------------------------------------------------------------
        */

        $mensaje = app()->getLocale() === 'en'

            ? 'Your account has been activated successfully. You can now sign in with your email and password.'

            : 'Tu cuenta fue activada correctamente. Ya puedes iniciar sesión con tu correo electrónico y contraseña.';

        return redirect()
            ->route('login')
            ->with('success', $mensaje)
            ->withHeaders(
                $this->cabecerasPrivacidad()
            );
    }


    /*
    |--------------------------------------------------------------------------
    | MOSTRAR FORMULARIO DE REENVÍO
    |--------------------------------------------------------------------------
    */

    public function solicitarReenvio(): Response
    {
        return $this->respuestaPrivada(
            'auth.activacion.reenvio',
            [

                'reenvioHabilitado' => (bool) config(
                    'contratacion.activacion.reenvio.habilitado',
                    true
                ),

            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PROCESAR SOLICITUD DE REENVÍO
    |--------------------------------------------------------------------------
    |
    | La respuesta pública no debe revelar si existe
    | una cuenta asociada al correo proporcionado.
    |
    */

    public function reenviar(
        ReenviarActivacionRequest $request
    ): RedirectResponse {

        $email = $request->getEmail();

        if (
            config(
                'contratacion.activacion.reenvio.habilitado',
                true
            )
        ) {

            try {

                $usuario = User::query()
                    ->where('email', $email)
                    ->first();

                if (
                    $usuario !== null
                    && $this->puedeSolicitarReenvio($usuario)
                ) {

                    $this->envios->reenviar($usuario);

                }

            } catch (Throwable $exception) {

                /*
                | No mostramos al visitante errores
                | específicos de cuentas o envíos.
                */

                $this->registrarError(
                    'reenviar_activacion',
                    $exception
                );

            }

        }

        /*
        |--------------------------------------------------------------------------
        | RESPUESTA PÚBLICA UNIFORME
        |--------------------------------------------------------------------------
        */

        $mensaje = app()->getLocale() === 'en'

            ? 'If there is an account awaiting activation associated with the email address provided and a new message can be sent, you will receive a new activation link. Please also check your spam folder.'

            : 'Si existe una cuenta pendiente de activación asociada a la dirección indicada y es posible realizar el envío, recibirás un nuevo enlace para activar tu cuenta. Recuerda revisar también tu carpeta de correo no deseado.';

        return redirect()
            ->route('activacion.reenvio')
            ->with('success', $mensaje)
            ->withHeaders(
                $this->cabecerasPrivacidad()
            );
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR USUARIO PARA REENVÍO
    |--------------------------------------------------------------------------
    */

    private function puedeSolicitarReenvio(
        User $usuario
    ): bool {

        return $usuario->isActivo()

            && $usuario->isEstudianteActivo()

            && !$usuario->hasAnyRole([
                'admin',
                'profesor',
            ])

            && !$usuario->hasVerifiedEmail()

            && $usuario->tieneActivacionPendiente();
    }


    /*
    |--------------------------------------------------------------------------
    | ENLACE INVÁLIDO
    |--------------------------------------------------------------------------
    |
    | Utilizamos una misma pantalla para enlaces
    | vencidos, revocados, utilizados o incorrectos.
    |
    */

    private function enlaceInvalido(): Response
    {
        return $this->respuestaPrivada(
            'auth.activacion.invalida',
            [],
            404
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RESPUESTAS PRIVADAS
    |--------------------------------------------------------------------------
    */

    private function respuestaPrivada(
        string $vista,
        array $datos = [],
        int $estado = 200
    ): Response {

        return response()
            ->view(
                $vista,
                $datos,
                $estado
            )
            ->withHeaders(
                $this->cabecerasPrivacidad()
            );
    }


    /*
    |--------------------------------------------------------------------------
    | CABECERAS DE SEGURIDAD
    |--------------------------------------------------------------------------
    |
    | Evitamos almacenar páginas de activación en caché
    | y transmitir sus URLs como referencia a otros sitios.
    |
    */

    private function cabecerasPrivacidad(): array
    {
        return [

            'Cache-Control' =>
                'no-store, no-cache, must-revalidate, private, max-age=0',

            'Pragma' =>
                'no-cache',

            'Expires' =>
                '0',

            'Referrer-Policy' =>
                'no-referrer',

            'X-Robots-Tag' =>
                'noindex, nofollow, noarchive',

            'X-Content-Type-Options' =>
                'nosniff',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTRO SEGURO DE INCIDENCIAS
    |--------------------------------------------------------------------------
    |
    | No registramos contraseñas, tokens, direcciones
    | de correo ni mensajes originales de excepciones.
    |
    */

    private function registrarError(
        string $operacion,
        Throwable $exception,
        ?ActivacionCuenta $activacion = null
    ): void {

        Log::warning(
            'Incidencia en el proceso de activación de cuentas.',
            [

                'operacion' => $operacion,

                'activacion_uuid' =>
                    $activacion?->uuid,

                'usuario_id' =>
                    $activacion?->user_id,

                'orden_id' =>
                    $activacion?->orden_id,

                'tipo_error' =>
                    get_class($exception),

            ]
        );
    }
}