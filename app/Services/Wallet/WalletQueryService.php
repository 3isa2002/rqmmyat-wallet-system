<?php

declare(strict_types=1);

namespace App\Services\Wallet;

use App\DTOs\TransactionFilterData;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

final class WalletQueryService
{
    /**
     * Retrieve wallet details, owner info, live balance, and recent transactions.
     *
     * @return array{wallet: Wallet, recent_transactions: Collection<int, WalletTransaction>}
     */
    public function getWalletWithRecentTransactions(int $walletId): array
    {
        $wallet = Wallet::query()
            ->with('user')
            ->findOrFail($walletId);

        $recentLimit = (int) config('wallet.limits.recent_transactions_limit', 10);

        $recentTransactions = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->with(['counterpartyWallet.user', 'transfer'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($recentLimit)
            ->get();

        return [
            'wallet' => $wallet,
            'recent_transactions' => $recentTransactions,
        ];
    }

    /**
     * Retrieve paginated and filtered transaction history for a specific wallet.
     *
     * @return LengthAwarePaginator<int, WalletTransaction>
     */
    public function getPaginatedTransactions(int $walletId, TransactionFilterData $filters): LengthAwarePaginator
    {
        Wallet::query()->findOrFail($walletId);

        return WalletTransaction::query()
            ->where('wallet_id', $walletId)
            ->with(['counterpartyWallet.user', 'transfer'])
            ->applyFilters($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters->perPage);
    }

    /**
     * Retrieve all wallets with owners and transaction counts for the dashboard.
     *
     * @return Collection<int, Wallet>
     */
    public function getAllWalletsForDashboard(): Collection
    {
        return Wallet::query()
            ->with('user')
            ->withCount('transactions')
            ->orderBy('id')
            ->get();
    }
}
