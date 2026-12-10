<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Wallet;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class TransferConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Use real committed MySQL InnoDB tables (no wrapping test transaction)
        // so separate parallel OS PHP processes contend on actual InnoDB row locks.
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('idempotency_keys')->truncate();
        DB::table('wallet_transactions')->truncate();
        DB::table('transfers')->truncate();
        DB::table('wallets')->truncate();
        DB::table('users')->truncate();
        Schema::enableForeignKeyConstraints();

        parent::tearDown();
    }

    public function test_concurrent_transfers_on_same_wallet_prevent_double_spend_race_condition(): void
    {
        // Sender has 100.00 EGP. Each concurrent worker tries to send 60.00 EGP (+ 2.00 min fee = 62.00 EGP).
        // Only ONE of the 5 simultaneous workers can succeed; 4 must fail with INSUFFICIENT_BALANCE.
        $sender = Wallet::factory()->withBalance('100.00')->create(['currency' => 'EGP']);
        $receiver = Wallet::factory()->withBalance('0.00')->create(['currency' => 'EGP']);

        $phpBinary = PHP_BINARY;
        $basePath = base_path();

        $workerScript = <<<'PHP'
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = $app->make(App\Services\Transfer\ExecuteTransferService::class);
try {
    $dto = new App\DTOs\TransferData(
        senderWalletId: (int) $argv[2],
        receiverWalletId: (int) $argv[3],
        amount: '60.00',
        idempotencyKey: 'concurrent-' . $argv[4] . '-' . uniqid('', true),
        description: 'Parallel worker #' . $argv[4],
    );
    $service->execute($dto);
    echo "SUCCESS";
    exit(0);
} catch (App\Exceptions\InsufficientBalanceException $e) {
    echo "INSUFFICIENT";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage());
    exit(1);
}
PHP;

        /** @var array<int, Process> $processes */
        $processes = [];
        for ($i = 1; $i <= 5; $i++) {
            $process = new Process(
                [$phpBinary, '-r', $workerScript, $basePath, (string) $sender->id, (string) $receiver->id, (string) $i],
                $basePath,
                [
                    'APP_ENV' => 'testing',
                    'DB_CONNECTION' => (string) config('database.default'),
                    'DB_HOST' => (string) config('database.connections.mysql.host'),
                    'DB_PORT' => (string) config('database.connections.mysql.port'),
                    'DB_DATABASE' => (string) config('database.connections.mysql.database'),
                    'DB_USERNAME' => (string) config('database.connections.mysql.username'),
                    'DB_PASSWORD' => (string) config('database.connections.mysql.password'),
                ]
            );
            $process->start();
            $processes[] = $process;
        }

        $outcomes = ['SUCCESS' => 0, 'INSUFFICIENT' => 0, 'OTHER' => 0];

        foreach ($processes as $process) {
            $process->wait();
            $out = trim($process->getOutput());
            if (isset($outcomes[$out])) {
                $outcomes[$out]++;
            } else {
                $outcomes['OTHER']++;
            }
        }

        $this->assertSame(1, $outcomes['SUCCESS'], 'Exactly 1 concurrent transfer should succeed.');
        $this->assertSame(4, $outcomes['INSUFFICIENT'], 'Exactly 4 concurrent transfers should be rejected for insufficient balance.');
        $this->assertSame(0, $outcomes['OTHER'], 'No unexpected errors or deadlocks should occur.');

        $sender->refresh();
        $receiver->refresh();

        $this->assertSame('38.00', (string) $sender->balance);
        $this->assertSame('60.00', (string) $receiver->balance);
        $this->assertSame(1, DB::table('transfers')->count());
        $this->assertSame(3, DB::table('wallet_transactions')->count());
    }

    public function test_bidirectional_concurrent_transfers_do_not_deadlock(): void
    {
        // Wallet A <-> Wallet B simultaneous opposite transfers (classic AB-BA deadlock scenario)
        $walletA = Wallet::factory()->withBalance('500.00')->create(['currency' => 'EGP']);
        $walletB = Wallet::factory()->withBalance('500.00')->create(['currency' => 'EGP']);

        $phpBinary = PHP_BINARY;
        $basePath = base_path();

        $workerScript = <<<'PHP'
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = $app->make(App\Services\Transfer\ExecuteTransferService::class);
$dto = new App\DTOs\TransferData(
    senderWalletId: (int) $argv[2],
    receiverWalletId: (int) $argv[3],
    amount: '100.00',
    idempotencyKey: 'bidir-' . $argv[4] . '-' . uniqid('', true),
    description: 'Bidirectional worker #' . $argv[4],
);
$service->execute($dto);
echo "OK";
PHP;

        $env = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => (string) config('database.default'),
            'DB_HOST' => (string) config('database.connections.mysql.host'),
            'DB_PORT' => (string) config('database.connections.mysql.port'),
            'DB_DATABASE' => (string) config('database.connections.mysql.database'),
            'DB_USERNAME' => (string) config('database.connections.mysql.username'),
            'DB_PASSWORD' => (string) config('database.connections.mysql.password'),
        ];

        $processes = [
            new Process([$phpBinary, '-r', $workerScript, $basePath, (string) $walletA->id, (string) $walletB->id, '1'], $basePath, $env),
            new Process([$phpBinary, '-r', $workerScript, $basePath, (string) $walletB->id, (string) $walletA->id, '2'], $basePath, $env),
            new Process([$phpBinary, '-r', $workerScript, $basePath, (string) $walletA->id, (string) $walletB->id, '3'], $basePath, $env),
            new Process([$phpBinary, '-r', $workerScript, $basePath, (string) $walletB->id, (string) $walletA->id, '4'], $basePath, $env),
        ];

        foreach ($processes as $p) {
            $p->start();
        }

        foreach ($processes as $p) {
            $p->wait();
            $this->assertSame(0, $p->getExitCode(), 'Worker failed: '.$p->getErrorOutput());
            $this->assertSame('OK', trim($p->getOutput()));
        }

        // Each wallet sent 2 * 100.00 (+ 2 * 2.00 min fee = 204.00) and received 2 * 100.00 (200.00) -> net -4.00 => 496.00!
        $walletA->refresh();
        $walletB->refresh();

        $this->assertSame('496.00', (string) $walletA->balance);
        $this->assertSame('496.00', (string) $walletB->balance);
        $this->assertSame(4, DB::table('transfers')->count());
    }
}
