<?php

declare(strict_types=1);

namespace App\Domains\Identity\Customer\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class CustomerEmailChangedNotification extends Notification
{
    private readonly ?string $preferredLocale;

    public function __construct(?string $locale = null)
    {
        $this->preferredLocale = $locale;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->recipientLocale($notifiable);

        return (new MailMessage)
            ->subject(Lang::get('notifications.email_changed_subject', [], $locale))
            ->greeting(Lang::get('notifications.mail_greeting', [], $locale))
            ->line(Lang::get('notifications.email_changed_intro', [], $locale))
            ->line(Lang::get('notifications.email_changed_sessions', [], $locale))
            ->line(Lang::get('notifications.email_changed_security', [], $locale));
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $this->preferredLocale ?? $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
