<?php

declare(strict_types=1);

namespace App\Domains\Identity\Customer\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CustomerEmailVerificationNotification extends Notification
{
    public function __construct(
        private readonly string $verificationUrl,
        private readonly string $locale = 'fr',
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = in_array($this->locale, ['fr', 'ar', 'en'], true) ? $this->locale : 'fr';

        return (new MailMessage)
            ->subject(Lang::get('customer.mail_verification_subject', [], $locale))
            ->greeting(Lang::get('customer.mail_verification_greeting', [], $locale))
            ->line(Lang::get('customer.mail_verification_intro', [], $locale))
            ->action(Lang::get('customer.mail_verification_action', [], $locale), $this->verificationUrl)
            ->line(Lang::get('customer.mail_verification_expiry', [], $locale))
            ->line(Lang::get('customer.mail_verification_ignore', [], $locale));
    }

declare(strict_types=1);

namespace App\Domains\Identity\Customer\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CustomerEmailVerificationNotification extends Notification
{
    public function __construct(
        private readonly string $verificationUrl,
        private readonly string $locale = 'fr',
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Vérifiez votre adresse e-mail — MAHLINE')
            ->greeting('Bienvenue sur MAHLINE,')
            ->line('Pour activer votre espace client, veuillez confirmer votre adresse e-mail.')
            ->action('Vérifier mon adresse e-mail', $this->verificationUrl)
            ->line('Ce lien est valable pendant 24 heures et ne peut être utilisé qu’une seule fois.')
            ->line('Si vous n’êtes pas à l’origine de cette inscription, ignorez ce message.');
    }
}
