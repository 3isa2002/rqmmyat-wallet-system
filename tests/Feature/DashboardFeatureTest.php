<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_wallets_live_balances_and_transfer_interface(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('RQMMYAT Wallet')
            ->assertSee('WLT-EGP-1001')
            ->assertSee('WLT-EGP-1002')
            ->assertSee('Ahmed Hassan')
            ->assertSee('Instant P2P Transfer')
            ->assertSee('Execute Instant Transfer');
    }
}
