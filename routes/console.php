<?php

use App\Modules\Stores\Domain\Models\ServiceRequest;
use App\Support\Outbox\DispatchOutboxJob;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Transactional outbox (KAN-45): send pending events, delete old sent rows.
Schedule::job(new DispatchOutboxJob)->everyTenSeconds();
Schedule::command('model:prune', ['--model' => [OutboxMessage::class]])->daily();

// "Notify me when you deliver here" (KAN-262): mobile numbers are kept 12 months.
Schedule::command('model:prune', ['--model' => [ServiceRequest::class]])->dailyAt('02:45')->timezone('Asia/Kolkata')->onOneServer();

// Vendor applications nobody sent (KAN-316): deleted with their files 30 days after the last save.
Schedule::command('partners:delete-old-drafts')->dailyAt('03:15')->timezone('Asia/Kolkata')->onOneServer()->withoutOverlapping();

// Product pictures (KAN-405): delete uploads nobody finished, restart resize jobs that got lost.
Schedule::command('catalog:clean-up-media')->hourly()->onOneServer()->withoutOverlapping();

// Imports and exports (KAN-407): delete old files, restart jobs that got lost.
Schedule::command('catalog:clean-up-files')->hourlyAt(20)->onOneServer()->withoutOverlapping();

// Product search (KAN-373): load the word list, index all products again, delete search counts after 90 days.
Schedule::command('catalog:refresh-search')->dailyAt('03:45')->timezone('Asia/Kolkata')->onOneServer()->withoutOverlapping();

// Audit retention (KAN-173): entries older than AUDIT_RETENTION_DAYS (default 1 year) move to the archive disk.
Schedule::command('identity:archive-audit')->dailyAt('02:30')->timezone('Asia/Kolkata')->onOneServer()->withoutOverlapping();

// Old price files, and price updates that a dead worker left behind (KAN-441)
Schedule::command('pricing:clean-up')->hourlyAt(35)->onOneServer()->withoutOverlapping();

// Batches past their last day to sell go off sale (KAN-501).
Schedule::command('inventory:block-expired')->dailyAt('00:05')->timezone('Asia/Kolkata')->onOneServer()->withoutOverlapping();

// Orders nobody paid in time give their pieces back, 15 minutes after they were placed (KAN-537).
Schedule::command('inventory:release-unpaid')->everyMinute()->onOneServer()->withoutOverlapping(10);

// "Notify me": who asked for a product that is back in stock (KAN-538).
Schedule::command('inventory:send-stock-alerts')->everyMinute()->onOneServer()->withoutOverlapping(10);
Schedule::command('inventory:clean-up-alerts')->dailyAt('03:30')->timezone('Asia/Kolkata')->onOneServer()->withoutOverlapping();

// Old stock files of vendors, and those a dead worker left behind (KAN-502).
Schedule::command('inventory:clean-up-files')->hourlyAt(50)->onOneServer()->withoutOverlapping();

// The stock on hand must be the sum of all movements and of all batches (KAN-500). It only reports.
Schedule::command('inventory:check-ledger')->dailyAt('04:15')->timezone('Asia/Kolkata')->onOneServer()->withoutOverlapping();
