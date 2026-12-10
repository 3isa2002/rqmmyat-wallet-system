<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\TransferData;
use Illuminate\Foundation\Http\FormRequest;

final class ExecuteTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $headerName = (string) config('wallet.idempotency.header_name', 'Idempotency-Key');
        $headerValue = $this->header($headerName);
        $fallbackBodyValue = $this->input('idempotency_key');

        $resolvedKey = is_string($headerValue) && trim($headerValue) !== ''
            ? trim($headerValue)
            : (is_string($fallbackBodyValue) ? trim($fallbackBodyValue) : null);

        $this->merge([
            'resolved_idempotency_key' => $resolvedKey,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $minAmount = (string) config('wallet.limits.min_transfer_amount', '1.00');
        $maxAmount = (string) config('wallet.limits.max_transfer_amount', '100000.00');

        return [
            'resolved_idempotency_key' => ['required', 'string', 'min:8', 'max:100'],
            'sender_wallet_id' => ['required', 'integer', 'min:1', 'exists:wallets,id'],
            'receiver_wallet_id' => ['required', 'integer', 'min:1', 'exists:wallets,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'min:'.$minAmount, 'max:'.$maxAmount],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'resolved_idempotency_key' => 'Idempotency-Key',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resolved_idempotency_key.required' => 'An Idempotency-Key header is required to protect against duplicate transfer processing.',
            'amount.decimal' => 'The transfer amount must have at most 2 decimal places.',
        ];
    }

    public function toDto(): TransferData
    {
        $description = $this->validated('description');

        return new TransferData(
            senderWalletId: (int) $this->validated('sender_wallet_id'),
            receiverWalletId: (int) $this->validated('receiver_wallet_id'),
            amount: (string) $this->validated('amount'),
            idempotencyKey: (string) $this->validated('resolved_idempotency_key'),
            description: is_string($description) && trim($description) !== '' ? trim($description) : null,
        );
    }
}
