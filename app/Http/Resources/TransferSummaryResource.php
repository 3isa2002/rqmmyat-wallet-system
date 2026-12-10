<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\TransferResultData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property TransferResultData $resource
 */
final class TransferSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TransferResultData $result */
        $result = $this->resource;
        $transfer = $result->transfer;

        return [
            'transfer' => [
                'id' => $transfer->id,
                'reference' => $transfer->reference,
                'status' => $transfer->status->value,
                'currency' => $transfer->currency,
                'amount' => (string) $transfer->amount,
                'applied_fee' => (string) $transfer->fee_amount,
                'total_deducted' => (string) $transfer->total_deducted,
                'fee_details' => $transfer->fee_rule_snapshot,
                'description' => $transfer->description,
                'sender_wallet' => [
                    'id' => $transfer->sender_wallet_id,
                    'wallet_number' => $transfer->senderWallet?->wallet_number,
                    'owner_name' => $transfer->senderWallet?->user?->name,
                ],
                'receiver_wallet' => [
                    'id' => $transfer->receiver_wallet_id,
                    'wallet_number' => $transfer->receiverWallet?->wallet_number,
                    'owner_name' => $transfer->receiverWallet?->user?->name,
                ],
                'created_at' => $transfer->created_at?->toIso8601String(),
            ],
            'applied_fee' => (string) $transfer->fee_amount,
            'total_deducted' => (string) $transfer->total_deducted,
            'updated_sender_balance' => $result->updatedSenderBalance,
        ];
    }
}
