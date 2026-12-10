<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfers', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('sender_wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->foreignId('receiver_wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->char('currency', 3);
            $table->decimal('amount', 18, 2);
            $table->decimal('fee_amount', 18, 2)->default(0.00);
            $table->decimal('total_deducted', 18, 2);
            $table->json('fee_rule_snapshot')->nullable();
            $table->string('status', 20)->default('completed');
            $table->string('idempotency_key', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->index(['sender_wallet_id', 'created_at'], 'idx_transfers_sender_created');
            $table->index(['receiver_wallet_id', 'created_at'], 'idx_transfers_receiver_created');
            $table->index(['status', 'created_at'], 'idx_transfers_status_created');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT chk_transfers_positive_amounts CHECK (amount > 0 AND fee_amount >= 0 AND total_deducted >= amount)');
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT chk_transfers_distinct_wallets CHECK (sender_wallet_id <> receiver_wallet_id)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
