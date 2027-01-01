<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expireMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Reset Kata Sandi - SDN 115 Turangga')
            ->greeting("Halo, {$notifiable->name}")
            ->line('Anda menerima email ini karena kami menerima permintaan reset kata sandi untuk akun Anda di Sistem Informasi Audit SDN 115 Turangga.')
            ->action('Reset Kata Sandi', $url)
            ->line("Tautan reset kata sandi ini berlaku selama {$expireMinutes} menit.")
            ->line('Jika Anda tidak merasa meminta reset kata sandi, silakan abaikan email ini.');
    }
}
