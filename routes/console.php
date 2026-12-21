<?php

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

// Audit retention (KAN-173): entries older than AUDIT_RETENTION_DAYS (default 1 year) move to the archive disk.
Schedule::command('identity:archive-audit')->dailyAt('02:30')->timezone('Asia/Kolkata')->onOneServer()->withoutOverlapping();
