<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListWalletTransactionsRequest;
use App\Http\Resources\WalletTransactionResource;
use App\Services\Wallet\WalletQueryService;
use Illuminate\Http\JsonResponse;

final class WalletTransactionController extends Controller
{
    public function __construct(
        private readonly WalletQueryService $walletQueryService,
    ) {}

    public function index(int $id, ListWalletTransactionsRequest $request): JsonResponse
    {
        $paginator = $this->walletQueryService->getPaginatedTransactions(
            walletId: $id,
            filters: $request->toFilterDto(),
        );

        return response()->json([
            'success' => true,
            'data' => WalletTransactionResource::collection($paginator->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }
}
