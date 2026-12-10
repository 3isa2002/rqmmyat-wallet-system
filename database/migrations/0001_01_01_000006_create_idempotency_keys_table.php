<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('idempotency_key', 100)->unique();
            $table->string('endpoint', 100);
            $table->char('request_hash', 64);
            $table->string('status', 20)->default('processing');
            $table->foreignId('transfer_id')->nullable()->constrained('transfers')->nullOnDelete();
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->json('response_body')->nullable();
            $table->dateTime('locked_until')->nullable();
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->index('expires_at', 'idx_idempotency_expires');
            $table->index(['status', 'locked_until'], 'idx_idempotency_status_lock');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
