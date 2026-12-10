<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExecuteTransferRequest;
use App\Http\Resources\TransferSummaryResource;
use App\Services\Idempotency\IdempotencyService;
use App\Services\Transfer\ExecuteTransferService;
use Illuminate\Http\JsonResponse;

final class TransferController extends Controller
{
    public function __construct(
        private readonly IdempotencyService $idempotencyService,
        private readonly ExecuteTransferService $transferService,
    ) {}

    public function store(ExecuteTransferRequest $request): JsonResponse
    {
        $transferDto = $request->toDto();

        $execution = $this->idempotencyService->execute(
            key: $transferDto->idempotencyKey,
            endpoint: 'POST /api/transfers',
            requestHash: $transferDto->canonicalPayloadHash(),
            operation: function () use ($transferDto, $request): array {
                $result = $this->transferService->execute($transferDto);

                return [
                    'transfer_id' => $result->transfer->id,
                    'status_code' => 201,
                    'body' => [
                        'success' => true,
                        'message' => 'Transfer executed successfully.',
                        'idempotent_replay' => false,
                        'data' => (new TransferSummaryResource($result))->resolve($request),
                    ],
                ];
            },
        );

        return response()
            ->json($execution['body'], $execution['status_code'])
            ->header('X-Idempotent-Replayed', $execution['replayed'] ? 'true' : 'false');
    }
}
