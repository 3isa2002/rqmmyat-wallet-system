<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletResource;
use App\Services\Transfer\TransferAnalyticsService;
use App\Services\Wallet\WalletQueryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly WalletQueryService $walletQueryService,
        private readonly TransferAnalyticsService $analyticsService,
    ) {}

    public function index(Request $request): View
    {
        $walletsPaginator = $this->walletQueryService->getPaginatedWallets(perPage: 12);
        $wallets = collect($walletsPaginator->items());
        $systemSummary = $this->walletQueryService->getSystemSummaryStats();
        $analytics = $this->analyticsService->getAnalytics('day', 'EGP');

        $initialWalletId = $wallets->first()?->id;
        $initialRecentTransactions = collect();

        if ($initialWalletId !== null) {
            $details = $this->walletQueryService->getWalletWithRecentTransactions($initialWalletId);
            $initialRecentTransactions = $details['recent_transactions'];
        }

        $walletsJson = $wallets
            ->map(fn ($wallet) => (new WalletResource($wallet))->resolve($request))
            ->values();

        return view('dashboard.index', [
            'wallets' => $wallets,
            'walletsMeta' => [
                'current_page' => $walletsPaginator->currentPage(),
                'last_page' => $walletsPaginator->lastPage(),
                'total' => $walletsPaginator->total(),
                'per_page' => $walletsPaginator->perPage(),
            ],
            'walletsJson' => $walletsJson,
            'systemSummary' => $systemSummary,
            'analytics' => $analytics,
            'initialWalletId' => $initialWalletId,
            'initialRecentTransactions' => $initialRecentTransactions,
            'feeConfig' => [
                'percentage' => (string) config('wallet.fees.percentage', '1.50'),
                'min_fee' => (string) config('wallet.fees.min_fee', '2.00'),
                'max_fee' => (string) config('wallet.fees.max_fee', '50.00'),
            ],
        ]);
    }
}
