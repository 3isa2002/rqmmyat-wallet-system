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
        if ($request->query('sample') === 'random') {
            $limit = (int) $request->query('limit', 60);
            $sampled = $this->walletQueryService->sampleRandomWallets($limit);

            return response()->json([
                'success' => true,
                'data' => $sampled->map(fn ($wallet) => (new WalletResource($wallet))->resolve($request))->values(),
                'system_summary' => $this->walletQueryService->getSystemSummaryStats(),
            ]);
        }

        $paginator = $this->walletQueryService->getPaginatedWallets(
            perPage: (int) $request->query('per_page', 12),
            search: is_string($request->query('search')) ? $request->query('search') : null,
            currency: is_string($request->query('currency')) ? $request->query('currency') : null,
            status: is_string($request->query('status')) ? $request->query('status') : null,
        );

        return response()->json([
            'success' => true,
            'data' => collect($paginator->items())->map(fn ($wallet) => (new WalletResource($wallet))->resolve($request))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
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
