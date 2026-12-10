<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table): void {
            $table->index(['currency', 'status', 'balance'], 'idx_wallets_summary_covering');
        });

        Schema::table('transfers', function (Blueprint $table): void {
            $table->index(
                ['status', 'created_at', 'currency', 'amount', 'fee_amount'],
                'idx_transfers_period_analytics'
            );
        });
    }

    public function down(): void
    {
        Schema::table('transfers', function (Blueprint $table): void {
            $table->dropIndex('idx_transfers_period_analytics');
        });

        Schema::table('wallets', function (Blueprint $table): void {
            $table->dropIndex('idx_wallets_summary_covering');
        });
    }
};
