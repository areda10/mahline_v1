<?php

declare(strict_types=1);

namespace App\Domains\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

final class InventorySecurityReportNotification extends Notification
{
    use Queueable;

    /** @param array<string, mixed> $payload */
    public function __construct(
        private readonly string $eventKey,
        private readonly array $payload,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'domain' => 'inventory',
            'event' => $this->eventKey,
            'title' => Lang::get(match ($this->eventKey) {
                'inventory.security_report.created' => 'notifications.inventory_security_report_created_title',
                'inventory.security_report.escalated' => 'notifications.inventory_security_report_escalated_title',
                'inventory.security_report.closed' => 'notifications.inventory_security_report_closed_title',
                'inventory.security_report.reopened' => 'notifications.inventory_security_report_reopened_title',
                default => 'notifications.inventory_security_report_updated_title',
            }, [], $this->recipientLocale($notifiable)),
            'message' => Lang::get('notifications.inventory_security_report_message', [], $this->recipientLocale($notifiable)),
            'url' => route('inventory.security-reports.index'),
            'report_id' => $this->payload['report_id'] ?? null,
            'cooperative_id' => $this->payload['cooperative_id'] ?? null,
            'cooperative_order_id' => $this->payload['cooperative_order_id'] ?? null,
            'urgency' => $this->payload['urgency'] ?? null,
            'status' => $this->payload['status'] ?? null,
            'occurred_at' => now()->toIso8601String(),
        ];
    }

    private function recipientLocale(object $notifiable): string
    {
        $locale = $notifiable->locale ?? config('app.locale', 'fr');

        return in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
    }
}
