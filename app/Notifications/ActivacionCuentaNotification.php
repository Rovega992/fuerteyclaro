<?php

namespace App\Notifications;

use App\Models\ActivacionCuenta;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use RuntimeException;

class ActivacionCuentaNotification extends Notification
{
    /*
    |--------------------------------------------------------------------------
    | CONSTRUCTOR
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private ActivacionCuenta $activacion,
        #[\SensitiveParameter]
        private string $token
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | CANALES DE NOTIFICACIÓN
    |--------------------------------------------------------------------------
    */

    public function via(object $notifiable): array
    {
        return ['mail'];
    }


    /*
    |--------------------------------------------------------------------------
    | CONSTRUIR CORREO ELECTRÓNICO
    |--------------------------------------------------------------------------
    */

    public function toMail(object $notifiable): MailMessage
    {
        $this->validarDestinatario($notifiable);

        $idioma = in_array(
            $notifiable->idioma,
            ['es', 'en'],
            true
        ) ? $notifiable->idioma : 'es';

        $url = $this->getUrlActivacion();

        $fechaVencimiento = $this->getFechaVencimiento(
            $notifiable,
            $idioma
        );

        if ($idioma === 'en') {

            return $this->correoIngles(
                $notifiable,
                $url,
                $fechaVencimiento
            );

        }

        return $this->correoEspanol(
            $notifiable,
            $url,
            $fechaVencimiento
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CORREO EN ESPAÑOL
    |--------------------------------------------------------------------------
    */

    private function correoEspanol(
        User $usuario,
        string $url,
        string $fechaVencimiento
    ): MailMessage {

        return (new MailMessage)

            ->subject(
                '¡Bienvenido a Fuerte y Claro! Activa tu cuenta'
            )

            ->greeting(
                '¡Hola, ' . $usuario->name . '!'
            )

            ->line(
                'Gracias por elegir Fuerte y Claro.'
            )

            ->line(
                'Hemos confirmado tu pago y creado tu cuenta de estudiante.'
            )

            ->line(
                'Estás a un paso de comenzar a disfrutar de tus encuentros de conversación en español.'
            )

            ->line(
                'Para acceder a tu espacio personal, activa tu cuenta y establece tu contraseña.'
            )

            ->action(
                'Activar mi cuenta',
                $url
            )

            ->line(
                'Este enlace es personal, puede utilizarse una sola vez y estará disponible hasta el '
                . $fechaVencimiento . '.'
            )

            ->line(
                'Si el enlace vence, podrás solicitar uno nuevo sin perder tu contratación.'
            )

            ->line(
                'Si no reconoces esta contratación, no utilices el enlace y ponte en contacto con nosotros.'
            )

            ->salutation(
                '¡Nos vemos pronto! — Fuerte y Claro'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | CORREO EN INGLÉS
    |--------------------------------------------------------------------------
    */

    private function correoIngles(
        User $usuario,
        string $url,
        string $fechaVencimiento
    ): MailMessage {

        return (new MailMessage)

            ->subject(
                'Welcome to Fuerte y Claro! Activate your account'
            )

            ->greeting(
                'Hello, ' . $usuario->name . '!'
            )

            ->line(
                'Thank you for choosing Fuerte y Claro.'
            )

            ->line(
                'We have confirmed your payment and created your student account.'
            )

            ->line(
                'You are one step away from enjoying your Spanish conversation sessions.'
            )

            ->line(
                'To access your personal space, activate your account and set your password.'
            )

            ->action(
                'Activate my account',
                $url
            )

            ->line(
                'This link is personal, can only be used once, and will remain valid until '
                . $fechaVencimiento . '.'
            )

            ->line(
                'If your link expires, you can request a new one without losing your purchase.'
            )

            ->line(
                'If you do not recognize this purchase, do not use the link and please contact us.'
            )

            ->salutation(
                'See you soon! — Fuerte y Claro'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | URL DE ACTIVACIÓN
    |--------------------------------------------------------------------------
    */

    private function getUrlActivacion(): string
    {
        return route('activacion.show', [

            'activacion' => $this->activacion->uuid,

            'token' => $this->token,

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR DESTINATARIO
    |--------------------------------------------------------------------------
    */

    private function validarDestinatario(
        object $notifiable
    ): void {

        if (!$notifiable instanceof User) {

            throw new RuntimeException(
                'El destinatario de la activación no es válido.'
            );

        }

        $this->activacion->refresh();

        $notifiable->refresh();

        if (
            (int) $this->activacion->user_id
            !== (int) $notifiable->id
        ) {

            throw new RuntimeException(
                'La activación no pertenece al destinatario.'
            );

        }

        if (
            mb_strtolower(trim($this->activacion->email))
            !== mb_strtolower(trim($notifiable->email))
        ) {

            throw new RuntimeException(
                'El correo del destinatario no coincide con la activación.'
            );

        }

        if (
            !$notifiable->isEstudianteActivo()
            || $notifiable->hasVerifiedEmail()
            || $notifiable->hasAnyRole(['admin', 'profesor'])
            || !$notifiable->tieneActivacionPendiente()
        ) {

            throw new RuntimeException(
                'El destinatario no puede recibir esta activación.'
            );

        }

        if (
            !$this->activacion->verificarToken(
                $this->token
            )
        ) {

            throw new RuntimeException(
                'El enlace de activación no es válido o ha vencido.'
            );

        }
    }


    /*
    |--------------------------------------------------------------------------
    | FORMATEAR FECHA DE VENCIMIENTO
    |--------------------------------------------------------------------------
    */

    private function getFechaVencimiento(
        User $usuario,
        string $idioma
    ): string {

        $zonaHoraria = $usuario->zona_horaria ?: 'UTC';

        try {

            $zonaHoraria = new \DateTimeZone(
                $zonaHoraria
            );

        } catch (\Exception $exception) {

            $zonaHoraria = new \DateTimeZone('UTC');

        }

        $fecha = $this->activacion->vence_at
            ->copy()
            ->setTimezone($zonaHoraria)
            ->locale($idioma);

        $formato = $idioma === 'en'
            ? 'MMMM D, YYYY [at] h:mm A'
            : 'D [de] MMMM [de] YYYY [a las] HH:mm';

        return $fecha->isoFormat($formato)
            . ' (' . $fecha->format('T') . ')';
    }
}