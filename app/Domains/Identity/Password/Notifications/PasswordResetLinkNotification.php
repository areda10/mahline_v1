<?php

declare(strict_types=1);

namespace App\Domains\Identity\Password\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PasswordResetLinkNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $resetUrl,
        private readonly string $locale = 'fr',
        private readonly bool $customerFlow = false,
    ) {}

    /**
     * Envoi direct : aucun worker de queue n'est requis.
     *
     * Le transport mail reste configurable dans Laravel.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if (! $this->customerFlow) {
            return (new MailMessage)
                ->subject('Réinitialisation de votre mot de passe MAHLINE')
                ->greeting('Bonjour,')
                ->line('Nous avons reçu une demande de réinitialisation de votre mot de passe MAHLINE.')
                ->action('Réinitialiser mon mot de passe', $this->resetUrl)
                ->line('Ce lien est valable pendant 30 minutes.')
                ->line('Si vous n’êtes pas à l’origine de cette demande, ignorez ce courriel.');
        }

        $locale = in_array($this->locale, ['fr', 'ar', 'en'], true) ? $this->locale : 'fr';

        return (new MailMessage)
            ->subject(Lang::get('customer.mail_reset_subject', [], $locale))
            ->greeting(Lang::get('customer.mail_reset_greeting', [], $locale))
            ->line(Lang::get('customer.mail_reset_intro', [], $locale))
            ->action(Lang::get('customer.mail_reset_action', [], $locale), $this->resetUrl)
            ->line(Lang::get('customer.mail_reset_expiry', [], $locale))
            ->line(Lang::get('customer.mail_reset_ignore', [], $locale));
    }

declare(strict_types=1);

namespace App\Domains\Identity\Password\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PasswordResetLinkNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $resetUrl,
        private readonly string $locale = 'fr',
        private readonly bool $customerFlow = false,
    ) {}

    /**
     * Envoi direct : aucun worker de queue n'est requis.
     *
     * Le transport mail reste configurable dans Laravel.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Réinitialisation de votre mot de passe MAHLINE')
            ->greeting('Bonjour,')
            ->line(
                'Nous avons reçu une demande de réinitialisation de votre mot de passe MAHLINE.'
            )
            ->action(
                'Réinitialiser mon mot de passe',
                $this->resetUrl,
            )
            ->line(
                'Ce lien est valable pendant 30 minutes.'
            )
            ->line(
                'Si vous n’êtes pas à l’origine de cette demande, ignorez ce courriel.'
            );
    }
}
