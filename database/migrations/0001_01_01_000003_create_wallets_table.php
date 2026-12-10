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
        Schema::create('wallets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('wallet_number', 32)->unique();
            $table->char('currency', 3)->default('EGP');
            $table->decimal('balance', 18, 2)->default(0.00);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['user_id', 'currency'], 'idx_wallets_user_currency');
            $table->index(['status', 'currency'], 'idx_wallets_status_currency');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT chk_wallets_non_negative_balance CHECK (balance >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
