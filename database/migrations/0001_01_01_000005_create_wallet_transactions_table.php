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
        Schema::create('wallet_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->foreignId('transfer_id')->nullable()->constrained('transfers')->restrictOnDelete();
            $table->foreignId('counterparty_wallet_id')->nullable()->constrained('wallets')->restrictOnDelete();
            $table->string('type', 30);
            $table->string('direction', 10);
            $table->char('currency', 3);
            $table->decimal('amount', 18, 2);
            $table->decimal('balance_before', 18, 2);
            $table->decimal('balance_after', 18, 2);
            $table->string('description', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['wallet_id', 'created_at', 'id'], 'idx_wtx_wallet_created');
            $table->index(['wallet_id', 'type', 'created_at'], 'idx_wtx_wallet_type_created');
            $table->index(['wallet_id', 'direction', 'created_at'], 'idx_wtx_wallet_dir_created');
            $table->index('transfer_id', 'idx_wtx_transfer');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE wallet_transactions ADD CONSTRAINT chk_wtx_valid_balances CHECK (amount > 0 AND balance_before >= 0 AND balance_after >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
