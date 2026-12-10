<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\DTOs\TransferData;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Enums\WalletStatus;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\Transfer\ExecuteTransferService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(ExecuteTransferService $transferService): void
    {
        $accounts = [
            [
                'name' => 'Ahmed Hassan',
                'email' => 'ahmed.hassan@rqmmyat-demo.test',
                'wallet_number' => 'WLT-EGP-1001',
                'currency' => 'EGP',
                'opening_balance' => '5000.00',
                'status' => WalletStatus::Active,
            ],
            [
                'name' => 'Sara Mahmoud',
                'email' => 'sara.mahmoud@rqmmyat-demo.test',
                'wallet_number' => 'WLT-EGP-1002',
                'currency' => 'EGP',
                'opening_balance' => '2500.00',
                'status' => WalletStatus::Active,
            ],
            [
                'name' => 'Mohamed Eissa',
                'email' => 'mohamed.eissa@rqmmyat-demo.test',
                'wallet_number' => 'WLT-EGP-1003',
                'currency' => 'EGP',
                'opening_balance' => '450.00',
                'status' => WalletStatus::Active,
            ],
            [
                'name' => 'Nour Ibrahim',
                'email' => 'nour.ibrahim@rqmmyat-demo.test',
                'wallet_number' => 'WLT-USD-2001',
                'currency' => 'USD',
                'opening_balance' => '1200.00',
                'status' => WalletStatus::Active,
            ],
            [
                'name' => 'Omar Khaled',
                'email' => 'omar.khaled@rqmmyat-demo.test',
                'wallet_number' => 'WLT-EGP-9001',
                'currency' => 'EGP',
                'opening_balance' => '850.00',
                'status' => WalletStatus::Frozen,
            ],
        ];

        /** @var array<string, Wallet> $wallets */
        $wallets = [];

        foreach ($accounts as $index => $account) {
            $user = User::query()->create([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make('password'),
            ]);

            $wallet = Wallet::query()->create([
                'user_id' => $user->id,
                'wallet_number' => $account['wallet_number'],
                'currency' => $account['currency'],
                'balance' => $account['opening_balance'],
                'status' => $account['status'],
            ]);

            WalletTransaction::query()->create([
                'reference' => sprintf('TXN-%s-INIT%04d', now()->format('Ymd'), $index + 1),
                'wallet_id' => $wallet->id,
                'transfer_id' => null,
                'counterparty_wallet_id' => null,
                'type' => TransactionType::Deposit,
                'direction' => TransactionDirection::Credit,
                'currency' => $wallet->currency,
                'amount' => $account['opening_balance'],
                'balance_before' => '0.00',
                'balance_after' => $account['opening_balance'],
                'description' => 'Opening wallet deposit',
                'metadata' => ['source' => 'system_seed'],
                'created_at' => now()->subHours(6),
            ]);

            $wallets[$account['wallet_number']] = $wallet;
        }

        // Execute realistic sample P2P transfers through the real domain service
        $sampleTransfers = [
            new TransferData(
                senderWalletId: $wallets['WLT-EGP-1001']->id,
                receiverWalletId: $wallets['WLT-EGP-1002']->id,
                amount: '400.00',
                idempotencyKey: 'seed-transfer-'.Str::uuid(),
                description: 'Project milestone settlement',
            ),
            new TransferData(
                senderWalletId: $wallets['WLT-EGP-1002']->id,
                receiverWalletId: $wallets['WLT-EGP-1003']->id,
                amount: '180.00',
                idempotencyKey: 'seed-transfer-'.Str::uuid(),
                description: 'Shared workspace reimbursement',
            ),
            new TransferData(
                senderWalletId: $wallets['WLT-EGP-1001']->id,
                receiverWalletId: $wallets['WLT-EGP-1003']->id,
                amount: '75.00',
                idempotencyKey: 'seed-transfer-'.Str::uuid(),
                description: 'Instant P2P balance top-up',
            ),
        ];

        foreach ($sampleTransfers as $transferData) {
            $transferService->execute($transferData);
        }
    }
}
