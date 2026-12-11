<?php

declare(strict_types=1);

namespace App\Domains\Identity\Customer\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class CustomerEmailVerificationNotification extends Notification
{
    private readonly string $preferredLocale;

    public function __construct(
        private readonly string $verificationUrl,
        string $locale = 'fr',
    ) {
        $this->preferredLocale = $locale;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = in_array($this->preferredLocale, ['fr', 'ar', 'en'], true) ? $this->preferredLocale : 'fr';

        return (new MailMessage)
            ->subject(Lang::get('customer.mail_verification_subject', [], $locale))
            ->greeting(Lang::get('customer.mail_verification_greeting', [], $locale))
            ->line(Lang::get('customer.mail_verification_intro', [], $locale))
            ->action(Lang::get('customer.mail_verification_action', [], $locale), $this->verificationUrl)
            ->line(Lang::get('customer.mail_verification_expiry', [], $locale))
            ->line(Lang::get('customer.mail_verification_ignore', [], $locale));
    }
}
