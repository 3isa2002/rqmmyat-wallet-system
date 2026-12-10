<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\TransactionFilterData;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

final class ListWalletTransactionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxPerPage = (int) config('wallet.limits.max_per_page', 100);

        return [
            'type' => ['nullable', 'string', new Enum(TransactionType::class)],
            'direction' => ['nullable', 'string', new Enum(TransactionDirection::class)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'min_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'max_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'gte:min_amount'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.$maxPerPage],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toFilterDto(): TransactionFilterData
    {
        $defaultPerPage = (int) config('wallet.limits.default_per_page', 15);
        $type = $this->validated('type');
        $direction = $this->validated('direction');
        $minAmount = $this->validated('min_amount');
        $maxAmount = $this->validated('max_amount');

        return new TransactionFilterData(
            type: is_string($type) ? TransactionType::from($type) : null,
            direction: is_string($direction) ? TransactionDirection::from($direction) : null,
            dateFrom: $this->validated('date_from'),
            dateTo: $this->validated('date_to'),
            minAmount: $minAmount !== null ? bcadd((string) $minAmount, '0', 2) : null,
            maxAmount: $maxAmount !== null ? bcadd((string) $maxAmount, '0', 2) : null,
            search: $this->validated('search'),
            perPage: (int) ($this->validated('per_page') ?? $defaultPerPage),
        );
    }
}
