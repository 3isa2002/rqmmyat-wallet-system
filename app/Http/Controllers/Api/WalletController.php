<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletResource;
use App\Services\Wallet\WalletQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WalletController extends Controller
{
    public function __construct(
        private readonly WalletQueryService $walletQueryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $wallets = $this->walletQueryService->getAllWalletsForDashboard();

        return response()->json([
            'success' => true,
            'data' => $wallets->map(fn ($wallet) => (new WalletResource($wallet))->resolve($request))->values(),
        ]);
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $result = $this->walletQueryService->getWalletWithRecentTransactions($id);

        return response()->json([
            'success' => true,
            'data' => (new WalletResource($result['wallet'], $result['recent_transactions']))->resolve($request),
        ]);
    }
}
