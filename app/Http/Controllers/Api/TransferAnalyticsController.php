<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Transfer\TransferAnalyticsService;
use App\Services\Wallet\WalletQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TransferAnalyticsController extends Controller
{
    public function __construct(
        private readonly TransferAnalyticsService $analyticsService,
        private readonly WalletQueryService $walletQueryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $period = (string) $request->query('period', 'day');
        $currency = (string) $request->query('currency', 'EGP');

        return response()->json([
            'success' => true,
            'data' => [
                'analytics' => $this->analyticsService->getAnalytics($period, $currency),
                'system_summary' => $this->walletQueryService->getSystemSummaryStats(),
            ],
        ]);
    }
}
