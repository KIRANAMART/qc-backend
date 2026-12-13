<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Transactional outbox (KAN-45). Shared platform tables, not owned by a business module.
 *   outbox_messages     events written in the same transaction as the change, sent to SQS by DispatchOutboxJob
 *   processed_messages  one row per (consumer, message) so IdempotentConsumer handles a message only once
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type', 150);
            $table->jsonb('payload');
            $table->timestampTz('occurred_at', 6);
            $table->timestampTz('available_at', 6);
            $table->timestampTz('dispatched_at', 6)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->index('dispatched_at');
        });

        // Small index the dispatcher scans: only rows not sent yet.
        DB::statement('CREATE INDEX outbox_messages_pending_idx ON outbox_messages (available_at, occurred_at) WHERE dispatched_at IS NULL');

        Schema::create('processed_messages', function (Blueprint $table): void {
            $table->string('consumer', 191);
            $table->uuid('message_id');
            $table->timestampTz('processed_at', 6);
            $table->primary(['consumer', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_messages');
        Schema::dropIfExists('outbox_messages');
    }
};
