<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment('StoreFront Pro - High Converting E-Commerce Platform');
})->purpose('Display an inspiring quote');

// Keep analytics tables small: page views for 13 months, unconverted carts for 6 months.
Artisan::command('analytics:prune', function () {
    $views = \App\Models\PageView::where('created_at', '<', now()->subMonths(13))->delete();
    $carts = \App\Models\CartSession::whereNull('order_id')->where('last_activity_at', '<', now()->subMonths(6))->delete();
    $this->info("Pruned {$views} page views and {$carts} old carts.");
})->purpose('Delete old analytics records');

\Illuminate\Support\Facades\Schedule::command('analytics:prune')->dailyAt('03:30');

// Email customers whose online payment was not completed (see App\Services\PaymentReminders).
Artisan::command('orders:remind-unpaid', function () {
    $r = \App\Services\PaymentReminders::run();
    $this->info("Reminders sent: {$r['sent']}, found paid at Paystack: {$r['recovered']}, skipped (newer order): {$r['skipped']}.");
})->purpose('Send payment reminders for unpaid online orders');

\Illuminate\Support\Facades\Schedule::command('orders:remind-unpaid')->everyFifteenMinutes()->withoutOverlapping();
