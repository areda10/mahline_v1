<?php

declare(strict_types=1);

namespace App\Domains\Identity\Password\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class PasswordResetLinkNotification extends Notification
{
    use Queueable;

    private readonly string $preferredLocale;

    public function __construct(
        private readonly string $resetUrl,
        string $locale = 'fr',
        private readonly bool $customerFlow = false,
    ) {
        $this->preferredLocale = $locale;
    }

    /**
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

        $locale = in_array($this->preferredLocale, ['fr', 'ar', 'en'], true) ? $this->preferredLocale : 'fr';

        return (new MailMessage)
            ->subject(Lang::get('customer.mail_reset_subject', [], $locale))
            ->greeting(Lang::get('customer.mail_reset_greeting', [], $locale))
            ->line(Lang::get('customer.mail_reset_intro', [], $locale))
            ->action(Lang::get('customer.mail_reset_action', [], $locale), $this->resetUrl)
            ->line(Lang::get('customer.mail_reset_expiry', [], $locale))
            ->line(Lang::get('customer.mail_reset_ignore', [], $locale));
    }
}
