<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('identity:tokens:prune-expired')
    ->daily()
    ->withoutOverlapping();

Schedule::command('identity:retention:prune')
    ->dailyAt('01:00')
    ->withoutOverlapping();

Schedule::command('identity:devices:promote-pending')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('media:purge-expired')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('media:cleanup-orphans')
    ->dailyAt('02:30')
    ->withoutOverlapping();

Schedule::command('media:verify-audit')
    ->dailyAt('03:00')
    ->withoutOverlapping();

Schedule::command('inventory:expire-reservations')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('inventory:publish-outbox')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('inventory:reconcile-alerts')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('inventory:escalate-security-reports')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('delivery:reconcile-missions')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('orders:escalate-overdue-cooperative-orders')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('orders:publish-customer-notification-outbox')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('finance:retry-invoice-emails')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('delivery:publish-cod-outbox')
    ->everyMinute()
    ->withoutOverlapping();
