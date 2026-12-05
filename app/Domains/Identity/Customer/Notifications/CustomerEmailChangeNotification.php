<?php

declare(strict_types=1);

namespace App\Domains\Identity\Customer\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class CustomerEmailChangeNotification extends Notification
{
    private readonly ?string $preferredLocale;

    public function __construct(
        private readonly string $verificationUrl,
        ?string $locale = null,
    ) {
        $this->preferredLocale = $locale;
    }

    public function verificationUrl(): string
    {
        return $this->verificationUrl;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->recipientLocale($notifiable);

        return (new MailMessage)
            ->subject(Lang::get('notifications.email_change_subject', [], $locale))
            ->greeting(Lang::get('notifications.mail_greeting', [], $locale))
            ->line(Lang::get('notifications.email_change_intro', [], $locale))
            ->line(Lang::get('notifications.email_change_instructions', [], $locale))
            ->action(Lang::get('notifications.email_change_action', [], $locale), $this->verificationUrl)
            ->line(Lang::get('notifications.email_change_expiry', [], $locale))
            ->line(Lang::get('notifications.email_change_ignore', [], $locale));
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $this->preferredLocale ?? $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
