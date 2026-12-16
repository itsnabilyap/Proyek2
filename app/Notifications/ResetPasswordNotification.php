<?php

namespace App\Notifications;

use App\Models\Pengaturan;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email "atur ulang kata sandi" berbahasa Indonesia dengan tampilan @bucket.imy
 * (pengganti email bawaan Laravel yang berbahasa Inggris dan berlogo Laravel).
 */
class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $toko = Pengaturan::ambil('nama_toko', '@bucket.imy');

        return (new MailMessage)
            ->subject("Atur ulang kata sandi akun {$toko}")
            ->view('emails.reset-password', [
                'nama'  => $notifiable->name,
                'toko'  => $toko,
                'url'   => route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]),
                'menit' => config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60),
                'wa'    => Pengaturan::teleponTampil(),
            ]);
    }
}
