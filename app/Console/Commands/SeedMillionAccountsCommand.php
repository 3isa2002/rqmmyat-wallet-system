<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\DTOs\TransferData;
use App\Services\Transfer\ExecuteTransferService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class SeedMillionAccountsCommand extends Command
{
    protected $signature = 'wallet:seed-million
        {--count=1000000 : Total number of users and wallets to provision}
        {--chunk=50000 : Bulk SQL insert batch size}
        {--only-history : Only seed multi-period historical transfers without truncating 1M accounts}';

    protected $description = 'Provision 1,000,000 users and 1,000,000 wallets using high-speed bulk SQL batches plus multi-period transfer history.';

    public function handle(ExecuteTransferService $transferService): int
    {
        if ((bool) $this->option('only-history')) {
            $maxId = (int) DB::table('wallets')->max('id');
            $this->seedHistoricalAnalyticsTransfers($transferService, max(100, $maxId));
            $this->components->info('Seeded multi-period historical transfers. Total transfers: '.DB::table('transfers')->count());

            return self::SUCCESS;
        }

        $total = max(100, (int) $this->option('count'));
        $chunkSize = max(1000, min(100000, (int) $this->option('chunk')));

        $t0 = microtime(true);
        $this->components->info(sprintf('Resetting tables and provisioning %s users + %s wallets...', number_format($total), number_format($total)));

        Schema::disableForeignKeyConstraints();
        DB::table('idempotency_keys')->truncate();
        DB::table('wallet_transactions')->truncate();
        DB::table('transfers')->truncate();
        DB::table('wallets')->truncate();
        DB::table('users')->truncate();
        Schema::enableForeignKeyConstraints();

        $staticPasswordHash = Hash::make('password');
        $now = now()->format('Y-m-d H:i:s');

        $supportsSequenceEngine = $this->supportsMariaDbSequence();

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('SET UNIQUE_CHECKS=0');

        $bar = $this->output->createProgressBar((int) ceil($total / $chunkSize));
        $bar->start();

        try {
            for ($start = 1; $start <= $total; $start += $chunkSize) {
                $end = min($total, $start + $chunkSize - 1);

                if ($supportsSequenceEngine) {
                    $seqTable = "seq_{$start}_to_{$end}";

                    DB::insert("
                        INSERT INTO users (id, name, email, password, created_at, updated_at)
                        SELECT
                            seq,
                            CASE seq
                                WHEN 1 THEN 'Ahmed Hassan'
                                WHEN 2 THEN 'Sara Mahmoud'
                                WHEN 3 THEN 'Mohamed Eissa'
                                WHEN 4 THEN 'Nour Ibrahim'
                                WHEN 5 THEN 'Omar Khaled'
                                ELSE CONCAT('Account Holder #', seq)
                            END,
                            CONCAT('user', seq, '@rqmmyat-wallet.test'),
                            ?,
                            ?,
                            ?
                        FROM {$seqTable}
                    ", [$staticPasswordHash, $now, $now]);

                    DB::insert("
                        INSERT INTO wallets (id, user_id, wallet_number, currency, balance, status, created_at, updated_at)
                        SELECT
                            seq,
                            seq,
                            CONCAT('WLT-', CASE WHEN seq % 10 = 4 THEN 'USD-' ELSE 'EGP-' END, LPAD(seq, 7, '0')),
                            CASE WHEN seq % 10 = 4 THEN 'USD' ELSE 'EGP' END,
                            ROUND(150 + ((seq * 7919) % 14850) + (((seq * 37) % 100) / 100), 2),
                            CASE
                                WHEN seq = 5 THEN 'frozen'
                                WHEN seq > 5 AND seq % 20 = 0 THEN 'frozen'
                                ELSE 'active'
                            END,
                            ?,
                            ?
                        FROM {$seqTable}
                    ", [$now, $now]);
                } else {
                    $this->insertPortableBatch($start, $end, $staticPasswordHash, $now);
                }

                $bar->advance();
            }
        } finally {
            DB::statement('SET UNIQUE_CHECKS=1');
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $bar->finish();
        $this->newLine(2);

        $this->components->info('Seeding realistic multi-period transfers across last hour, today, week, and month...');
        $this->seedHistoricalAnalyticsTransfers($transferService, $total);

        $elapsed = round(microtime(true) - $t0, 2);
        $this->components->info(sprintf(
            'Successfully provisioned %s users and %s wallets in %s seconds!',
            number_format((int) DB::table('users')->count()),
            number_format((int) DB::table('wallets')->count()),
            $elapsed
        ));

        return self::SUCCESS;
    }

    private function supportsMariaDbSequence(): bool
    {
        try {
            $res = DB::select('SELECT seq FROM seq_1_to_1');

            return count($res) === 1;
        } catch (\Throwable) {
            return false;
        }
    }

    private function insertPortableBatch(int $start, int $end, string $passwordHash, string $now): void
    {
        $userRows = [];
        $walletRows = [];

        for ($id = $start; $id <= $end; $id++) {
            $isUsd = ($id % 10 === 4);
            $currency = $isUsd ? 'USD' : 'EGP';
            $isFrozen = ($id === 5) || ($id > 5 && $id % 20 === 0);
            $balance = number_format(150 + (($id * 7919) % 14850) + ((($id * 37) % 100) / 100), 2, '.', '');

            $userRows[] = [
                'id' => $id,
                'name' => "Account Holder #{$id}",
                'email' => "user{$id}@rqmmyat-wallet.test",
                'password' => $passwordHash,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $walletRows[] = [
                'id' => $id,
                'user_id' => $id,
                'wallet_number' => sprintf('WLT-%s-%07d', $currency, $id),
                'currency' => $currency,
                'balance' => $balance,
                'status' => $isFrozen ? 'frozen' : 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($userRows) === 2000) {
                DB::table('users')->insert($userRows);
                DB::table('wallets')->insert($walletRows);
                $userRows = [];
                $walletRows = [];
            }
        }

        if ($userRows !== []) {
            DB::table('users')->insert($userRows);
            DB::table('wallets')->insert($walletRows);
        }
    }

    private function seedHistoricalAnalyticsTransfers(ExecuteTransferService $transferService, int $maxWalletId): void
    {
        // Pick active EGP wallet IDs (IDs where id % 10 != 4 and id % 20 != 0 and id != 5)
        $pickActiveEgpId = static function (int $seed) use ($maxWalletId): int {
            $candidate = (($seed * 104729) % max(50, $maxWalletId)) + 1;
            while ($candidate === 5 || $candidate % 10 === 4 || $candidate % 20 === 0) {
                $candidate = ($candidate % $maxWalletId) + 1;
            }

            return $candidate;
        };

        // Create 80 historical transfers distributed across:
        // - 20 in last 55 minutes (Hour view)
        // - 20 across earlier hours today (Day view)
        // - 20 across past 2-6 days (Week view)
        // - 20 across past 8-28 days (Month view)
        $amounts = ['25.00', '45.00', '72.50', '95.00', '110.25', '125.00', '135.75', '140.00'];

        for ($i = 1; $i <= 80; $i++) {
            $senderId = $pickActiveEgpId($i * 3 + 1);
            $receiverId = $pickActiveEgpId($i * 7 + 2);
            if ($senderId === $receiverId) {
                $receiverId = 2;
                $senderId = 1;
            }

            try {
                $result = $transferService->execute(new TransferData(
                    senderWalletId: $senderId,
                    receiverWalletId: $receiverId,
                    amount: $amounts[$i % count($amounts)],
                    idempotencyKey: 'hist-seed-'.Str::uuid(),
                    description: "Seeded transfer #{$i}",
                ));
            } catch (\Throwable) {
                continue;
            }

            if ($i <= 20) {
                $backdated = now()->subMinutes(($i * 2) % 55);
            } elseif ($i <= 40) {
                $backdated = now()->subHours((($i - 20) % 20) + 1)->subMinutes($i);
            } elseif ($i <= 60) {
                $backdated = now()->subDays((($i - 40) % 6) + 1)->subHours($i % 12);
            } else {
                $backdated = now()->subDays((($i - 60) % 21) + 7)->subHours($i % 12);
            }

            DB::table('transfers')
                ->where('id', $result->transfer->id)
                ->update([
                    'created_at' => $backdated,
                    'updated_at' => $backdated,
                ]);

            DB::table('wallet_transactions')
                ->where('transfer_id', $result->transfer->id)
                ->update(['created_at' => $backdated]);
        }
    }
}
