<?php

declare(strict_types=1);

namespace App\Services\Transfer;

use App\Enums\TransferStatus;
use App\Models\Transfer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class TransferAnalyticsService
{
    public const SUPPORTED_PERIODS = ['hour', 'day', 'week', 'month'];

    /**
     * Compute transfer counts, principal volume moved, fees collected,
     * multi-period overview (hour, day, week, month), and time-bucket chart series.
     *
     * @return array<string, mixed>
     */
    public function getAnalytics(string $period = 'day', string $currency = 'EGP'): array
    {
        $period = in_array($period, self::SUPPORTED_PERIODS, true) ? $period : 'day';
        $currency = strtoupper($currency);

        $now = CarbonImmutable::now();
        $hourStart = $now->subHour();
        $dayStart = $now->subHours(24);
        $weekStart = $now->subDays(6)->startOfDay();
        $monthStart = $now->subDays(29)->startOfDay();

        // Single index-backed scan over last 30 days computes Hour, Day, Week, and Month summaries at once
        $overviewRow = DB::table('transfers')
            ->where('status', TransferStatus::Completed->value)
            ->where('currency', $currency)
            ->where('created_at', '>=', $monthStart->format('Y-m-d H:i:s'))
            ->selectRaw('
                COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS hour_count,
                COALESCE(SUM(CASE WHEN created_at >= ? THEN amount ELSE 0 END), 0) AS hour_volume,
                COALESCE(SUM(CASE WHEN created_at >= ? THEN fee_amount ELSE 0 END), 0) AS hour_fees,

                COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS day_count,
                COALESCE(SUM(CASE WHEN created_at >= ? THEN amount ELSE 0 END), 0) AS day_volume,
                COALESCE(SUM(CASE WHEN created_at >= ? THEN fee_amount ELSE 0 END), 0) AS day_fees,

                COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS week_count,
                COALESCE(SUM(CASE WHEN created_at >= ? THEN amount ELSE 0 END), 0) AS week_volume,
                COALESCE(SUM(CASE WHEN created_at >= ? THEN fee_amount ELSE 0 END), 0) AS week_fees,

                COUNT(*) AS month_count,
                COALESCE(SUM(amount), 0) AS month_volume,
                COALESCE(SUM(fee_amount), 0) AS month_fees
            ', [
                $hourStart->format('Y-m-d H:i:s'),
                $hourStart->format('Y-m-d H:i:s'),
                $hourStart->format('Y-m-d H:i:s'),
                $dayStart->format('Y-m-d H:i:s'),
                $dayStart->format('Y-m-d H:i:s'),
                $dayStart->format('Y-m-d H:i:s'),
                $weekStart->format('Y-m-d H:i:s'),
                $weekStart->format('Y-m-d H:i:s'),
                $weekStart->format('Y-m-d H:i:s'),
            ])
            ->first();

        $periodsOverview = [
            'hour' => $this->formatSummarySlot(
                label: 'Last Hour (60m)',
                count: (int) ($overviewRow->hour_count ?? 0),
                volume: (string) ($overviewRow->hour_volume ?? '0.00'),
                fees: (string) ($overviewRow->hour_fees ?? '0.00'),
            ),
            'day' => $this->formatSummarySlot(
                label: 'Last 24 Hours (Today)',
                count: (int) ($overviewRow->day_count ?? 0),
                volume: (string) ($overviewRow->day_volume ?? '0.00'),
                fees: (string) ($overviewRow->day_fees ?? '0.00'),
            ),
            'week' => $this->formatSummarySlot(
                label: 'Last 7 Days (Week)',
                count: (int) ($overviewRow->week_count ?? 0),
                volume: (string) ($overviewRow->week_volume ?? '0.00'),
                fees: (string) ($overviewRow->week_fees ?? '0.00'),
            ),
            'month' => $this->formatSummarySlot(
                label: 'Last 30 Days (Month)',
                count: (int) ($overviewRow->month_count ?? 0),
                volume: (string) ($overviewRow->month_volume ?? '0.00'),
                fees: (string) ($overviewRow->month_fees ?? '0.00'),
            ),
        ];

        $buckets = $this->buildTimeSeriesBuckets($period, $currency, $now);

        $recentTransfers = Transfer::query()
            ->with(['senderWallet.user', 'receiverWallet.user'])
            ->where('currency', $currency)
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (Transfer $t) => [
                'id' => $t->id,
                'reference' => $t->reference,
                'amount' => (string) $t->amount,
                'fee_amount' => (string) $t->fee_amount,
                'total_deducted' => (string) $t->total_deducted,
                'currency' => $t->currency,
                'sender_wallet_number' => $t->senderWallet?->wallet_number,
                'sender_name' => $t->senderWallet?->user?->name,
                'receiver_wallet_number' => $t->receiverWallet?->wallet_number,
                'receiver_name' => $t->receiverWallet?->user?->name,
                'created_at' => $t->created_at?->toIso8601String(),
            ])
            ->values();

        return [
            'active_period' => $period,
            'currency' => $currency,
            'selected_summary' => $periodsOverview[$period],
            'periods_overview' => $periodsOverview,
            'series' => $buckets,
            'recent_transfers' => $recentTransfers,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSummarySlot(string $label, int $count, string $volume, string $fees): array
    {
        $normVolume = bcadd($volume, '0', 2);
        $normFees = bcadd($fees, '0', 2);
        $grossDeducted = bcadd($normVolume, $normFees, 2);
        $avgTransfer = $count > 0 ? bcdiv($normVolume, (string) $count, 2) : '0.00';

        return [
            'label' => $label,
            'transfers_count' => $count,
            'transferred_volume' => $normVolume,
            'fees_collected' => $normFees,
            'gross_total_deducted' => $grossDeducted,
            'average_transfer_amount' => $avgTransfer,
        ];
    }

    /**
     * @return array<int, array{bucket_key: string, label: string, transfers_count: int, transferred_volume: string, fees_collected: string}>
     */
    private function buildTimeSeriesBuckets(string $period, string $currency, CarbonImmutable $now): array
    {
        if ($period === 'hour') {
            // 12 x 5-minute buckets over the last 60 minutes
            $start = $now->subMinutes(55)->startOfMinute();
            $rows = DB::table('transfers')
                ->where('status', TransferStatus::Completed->value)
                ->where('currency', $currency)
                ->where('created_at', '>=', $start->format('Y-m-d H:i:s'))
                ->select(['amount', 'fee_amount', 'created_at'])
                ->get();

            $slots = [];
            for ($i = 11; $i >= 0; $i--) {
                $slotEnd = $now->subMinutes($i * 5);
                $slotStart = $slotEnd->subMinutes(5);
                $slots[] = [
                    'start' => $slotStart,
                    'end' => $slotEnd,
                    'label' => $slotEnd->format('H:i'),
                    'count' => 0,
                    'volume' => '0.00',
                    'fees' => '0.00',
                ];
            }

            foreach ($rows as $row) {
                $ts = CarbonImmutable::parse((string) $row->created_at);
                foreach ($slots as &$slot) {
                    if ($ts->greaterThan($slot['start']) && $ts->lessThanOrEqualTo($slot['end'])) {
                        $slot['count']++;
                        $slot['volume'] = bcadd($slot['volume'], (string) $row->amount, 2);
                        $slot['fees'] = bcadd($slot['fees'], (string) $row->fee_amount, 2);
                        break;
                    }
                }
                unset($slot);
            }

            return array_map(static fn (array $s) => [
                'bucket_key' => $s['label'],
                'label' => $s['label'],
                'transfers_count' => $s['count'],
                'transferred_volume' => $s['volume'],
                'fees_collected' => $s['fees'],
            ], $slots);
        }

        if ($period === 'day') {
            // 24 hourly buckets
            $start = $now->subHours(23)->startOfHour();
            $grouped = DB::table('transfers')
                ->where('status', TransferStatus::Completed->value)
                ->where('currency', $currency)
                ->where('created_at', '>=', $start->format('Y-m-d H:i:s'))
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:00') AS bucket_key, COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS vol, COALESCE(SUM(fee_amount), 0) AS fees")
                ->groupBy('bucket_key')
                ->get()
                ->keyBy('bucket_key');

            $buckets = [];
            for ($i = 23; $i >= 0; $i--) {
                $h = $now->subHours($i)->startOfHour();
                $key = $h->format('Y-m-d H:00');
                $found = $grouped->get($key);
                $buckets[] = [
                    'bucket_key' => $key,
                    'label' => $h->format('H:00'),
                    'transfers_count' => (int) ($found->cnt ?? 0),
                    'transferred_volume' => bcadd((string) ($found->vol ?? '0.00'), '0', 2),
                    'fees_collected' => bcadd((string) ($found->fees ?? '0.00'), '0', 2),
                ];
            }

            return $buckets;
        }

        // 'week' (7 daily buckets) or 'month' (30 daily buckets)
        $days = $period === 'week' ? 7 : 30;
        $start = $now->subDays($days - 1)->startOfDay();

        $grouped = DB::table('transfers')
            ->where('status', TransferStatus::Completed->value)
            ->where('currency', $currency)
            ->where('created_at', '>=', $start->format('Y-m-d H:i:s'))
            ->selectRaw('DATE(created_at) AS bucket_key, COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS vol, COALESCE(SUM(fee_amount), 0) AS fees')
            ->groupBy('bucket_key')
            ->get()
            ->keyBy('bucket_key');

        $buckets = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = $now->subDays($i)->startOfDay();
            $key = $d->format('Y-m-d');
            $found = $grouped->get($key);
            $buckets[] = [
                'bucket_key' => $key,
                'label' => $days === 7 ? $d->format('D d M') : $d->format('d M'),
                'transfers_count' => (int) ($found->cnt ?? 0),
                'transferred_volume' => bcadd((string) ($found->vol ?? '0.00'), '0', 2),
                'fees_collected' => bcadd((string) ($found->fees ?? '0.00'), '0', 2),
            ];
        }

        return $buckets;
    }
}
