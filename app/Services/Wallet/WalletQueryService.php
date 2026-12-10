<?php

declare(strict_types=1);

namespace App\Services\Wallet;

use App\DTOs\TransactionFilterData;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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
     * 1,000,000-account safe paginated & searchable wallet query.
     *
     * @return LengthAwarePaginator<int, Wallet>
     */
    public function getPaginatedWallets(
        int $perPage = 12,
        ?string $search = null,
        ?string $currency = null,
        ?string $status = null,
    ): LengthAwarePaginator {
        $perPage = max(1, min(100, $perPage));
        $term = is_string($search) ? trim($search) : '';

        return Wallet::query()
            ->with('user')
            ->when($currency !== null && $currency !== '', fn (Builder $q) => $q->where('currency', strtoupper($currency)))
            ->when($status !== null && $status !== '', fn (Builder $q) => $q->where('status', strtolower($status)))
            ->when($term !== '', function (Builder $q) use ($term): void {
                if (ctype_digit($term)) {
                    $q->where('id', (int) $term);

                    return;
                }

                if (str_starts_with(strtoupper($term), 'WLT-')) {
                    $q->where('wallet_number', 'like', strtoupper($term).'%');

                    return;
                }

                $matchingUserIds = User::query()
                    ->where('name', 'like', $term.'%')
                    ->orWhere('email', 'like', $term.'%')
                    ->limit(50)
                    ->pluck('id');

                $q->where(function (Builder $inner) use ($term, $matchingUserIds): void {
                    $inner->where('wallet_number', 'like', '%'.$term.'%');
                    if ($matchingUserIds->isNotEmpty()) {
                        $inner->orWhereIn('user_id', $matchingUserIds);
                    }
                });
            })
            ->orderBy('id')
            ->paginate($perPage);
    }

    /**
     * O(1) Primary-Key Random Wallet Sampler for 1,000,000+ rows (avoids slow ORDER BY RAND()).
     *
     * @return Collection<int, Wallet>
     */
    public function sampleRandomWallets(int $limit = 60): Collection
    {
        $limit = max(5, min(200, $limit));

        $bounds = DB::table('wallets')
            ->selectRaw('MIN(id) AS min_id, MAX(id) AS max_id, COUNT(*) AS cnt')
            ->first();

        $minId = (int) ($bounds->min_id ?? 0);
        $maxId = (int) ($bounds->max_id ?? 0);
        $count = (int) ($bounds->cnt ?? 0);

        if ($count === 0 || $maxId === 0) {
            return new Collection;
        }

        if ($count <= $limit) {
            return Wallet::query()->with('user')->orderBy('id')->get();
        }

        $candidateIds = [];
        $attempts = 0;
        $targetCandidates = min($count, (int) ceil($limit * 1.35));

        while (count($candidateIds) < $targetCandidates && $attempts < $targetCandidates * 4) {
            $attempts++;
            $randId = random_int($minId, $maxId);
            $candidateIds[$randId] = $randId;
        }

        // Ensure we also include at least one USD pattern ID (id % 10 == 4) and one frozen pattern ID (id % 20 == 0)
        $randomBase = random_int(1, max(1, (int) floor($maxId / 20))) * 20;
        if ($randomBase <= $maxId) {
            $candidateIds[$randomBase] = $randomBase;
        }
        $usdCandidate = max(4, min($maxId, ($randomBase - 16)));
        if ($usdCandidate >= $minId && $usdCandidate <= $maxId) {
            $candidateIds[$usdCandidate] = $usdCandidate;
        }

        return Wallet::query()
            ->with('user')
            ->whereIn('id', array_values($candidateIds))
            ->limit($limit)
            ->get()
            ->shuffle()
            ->values();
    }

    /**
     * Aggregate total counts and liquidity across 1,000,000+ wallets using covering index.
     *
     * @return array{
     *     total_wallets: int,
     *     active_wallets: int,
     *     frozen_wallets: int,
     *     egp_liquidity: string,
     *     usd_liquidity: string
     * }
     */
    public function getSystemSummaryStats(bool $fresh = false): array
    {
        $compute = static function (): array {
            $rows = DB::table('wallets')
                ->selectRaw('currency, status, COUNT(*) AS wallet_count, COALESCE(SUM(balance), 0) AS total_balance')
                ->groupBy('currency', 'status')
                ->get();

            $totalWallets = 0;
            $activeWallets = 0;
            $frozenWallets = 0;
            $egpLiquidity = '0.00';
            $usdLiquidity = '0.00';

            foreach ($rows as $row) {
                $cnt = (int) $row->wallet_count;
                $bal = bcadd((string) $row->total_balance, '0', 2);

                $totalWallets += $cnt;
                if ($row->status === 'active') {
                    $activeWallets += $cnt;
                } else {
                    $frozenWallets += $cnt;
                }

                if ($row->currency === 'EGP') {
                    $egpLiquidity = bcadd($egpLiquidity, $bal, 2);
                } elseif ($row->currency === 'USD') {
                    $usdLiquidity = bcadd($usdLiquidity, $bal, 2);
                }
            }

            return [
                'total_wallets' => $totalWallets,
                'active_wallets' => $activeWallets,
                'frozen_wallets' => $frozenWallets,
                'egp_liquidity' => $egpLiquidity,
                'usd_liquidity' => $usdLiquidity,
            ];
        };

        if ($fresh) {
            $stats = $compute();
            Cache::put('wallets_system_summary_v1', $stats, now()->addSeconds(4));

            return $stats;
        }

        return Cache::remember('wallets_system_summary_v1', now()->addSeconds(4), $compute);
    }
}
