@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-slate-50 pb-16">
    {{-- Top Navigation Header --}}
    <header class="border-b border-slate-200 bg-slate-900 text-white shadow-sm">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500 font-bold text-slate-950 shadow-sm">
                    R
                </div>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-white sm:text-xl">
                        RQMMYAT Wallet &amp; Instant Transfer System
                    </h1>
                    <p class="text-xs text-slate-400">
                        Peer-to-Peer Ledger Console &bull; ACID Locked &bull; Idempotency Protected
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-1.5 text-xs text-slate-300">
                    <span class="font-medium text-emerald-400">Server Fee Policy:</span>
                    {{ $feeConfig['percentage'] }}% (Min {{ $feeConfig['min_fee'] }} / Max {{ $feeConfig['max_fee'] }})
                </div>
                <button
                    type="button"
                    id="btn-open-transfer-modal"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 focus:ring-offset-slate-900"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                    </svg>
                    New Instant Transfer
                </button>
            </div>
        </div>
    </header>

    {{-- Toast Notification Container --}}
    <div id="toast-container" class="fixed right-4 top-4 z-50 flex max-w-md flex-col gap-2"></div>

    <main class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        {{-- Summary KPI Strip --}}
        <section class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Managed Wallets</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p id="kpi-total-wallets" class="text-2xl font-bold text-slate-900">{{ $wallets->count() }}</p>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                        {{ $wallets->where('status', \App\Enums\WalletStatus::Active)->count() }} Active
                    </span>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total EGP Liquidity</p>
                <p id="kpi-egp-total" class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format((float) $wallets->where('currency', 'EGP')->sum('balance'), 2) }} <span class="text-sm font-medium text-slate-500">EGP</span>
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total USD Liquidity</p>
                <p id="kpi-usd-total" class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format((float) $wallets->where('currency', 'USD')->sum('balance'), 2) }} <span class="text-sm font-medium text-slate-500">USD</span>
                </p>
            </div>
        </section>

        {{-- Wallets Cards Grid --}}
        <section class="mb-8">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">User Wallets &amp; Live Balances</h2>
                    <p class="text-xs text-slate-500">Select any wallet card to inspect its live audit trail or initiate a P2P transfer.</p>
                </div>
                <button
                    type="button"
                    id="btn-refresh-wallets"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-2xs transition hover:bg-slate-50"
                >
                    Refresh Balances
                </button>
            </div>

            <div id="wallets-grid" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($wallets as $wallet)
                    @php
                        $isSelected = $wallet->id === $initialWalletId;
                        $isActive = $wallet->status === \App\Enums\WalletStatus::Active;
                    @endphp
                    <div
                        data-wallet-card="{{ $wallet->id }}"
                        class="wallet-card group relative cursor-pointer rounded-xl border p-5 transition duration-150 {{ $isSelected ? 'border-emerald-500 bg-emerald-50/30 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-slate-300' }} shadow-xs"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-slate-500">{{ $wallet->wallet_number }}</span>
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-700">{{ $wallet->currency }}</span>
                                </div>
                                <h3 class="mt-1 text-base font-bold text-slate-900">{{ $wallet->user?->name ?? 'Unknown User' }}</h3>
                                <p class="text-xs text-slate-500">{{ $wallet->user?->email }}</p>
                            </div>
                            <span
                                data-wallet-status="{{ $wallet->id }}"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isActive ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}"
                            >
                                {{ ucfirst($wallet->status->value) }}
                            </span>
                        </div>

                        <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-4">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Available Balance</p>
                                <p class="mt-0.5 text-xl font-bold tracking-tight text-slate-900">
                                    <span data-wallet-balance="{{ $wallet->id }}">{{ number_format((float) $wallet->balance, 2) }}</span>
                                    <span class="text-xs font-semibold text-slate-500">{{ $wallet->currency }}</span>
                                </p>
                            </div>

                            <button
                                type="button"
                                data-quick-send="{{ $wallet->id }}"
                                class="btn-quick-send cursor-pointer rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-600"
                            >
                                Send Funds
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Main Workspace: Inline Transfer Panel + Selected Wallet Transaction Audit Trail --}}
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Left Column: Seamless P2P Transfer Form --}}
            <div class="lg:col-span-4">
                <div id="transfer-panel-card" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Instant P2P Transfer</h2>
                            <p class="text-xs text-slate-500">Zero-reload execution with server-side fee calculation.</p>
                        </div>
                        <span class="rounded-md bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700">LIVE API</span>
                    </div>

                    {{-- Inline Feedback Alert Box --}}
                    <div id="transfer-feedback" class="mb-4 hidden rounded-lg border p-3.5 text-xs"></div>

                    <form id="transfer-form" class="space-y-4" novalidate>
                        <div>
                            <label for="sender_wallet_id" class="block text-xs font-semibold text-slate-700">Sender Wallet</label>
                            <select
                                id="sender_wallet_id"
                                name="sender_wallet_id"
                                required
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                                @foreach ($wallets as $wallet)
                                    <option value="{{ $wallet->id }}" data-currency="{{ $wallet->currency }}">
                                        {{ $wallet->wallet_number }} — {{ $wallet->user?->name }} ({{ number_format((float) $wallet->balance, 2) }} {{ $wallet->currency }}){{ $wallet->status !== \App\Enums\WalletStatus::Active ? ' [' . strtoupper($wallet->status->value) . ']' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="receiver_wallet_id" class="block text-xs font-semibold text-slate-700">Receiver Wallet</label>
                            <select
                                id="receiver_wallet_id"
                                name="receiver_wallet_id"
                                required
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                                @foreach ($wallets as $index => $wallet)
                                    <option value="{{ $wallet->id }}" {{ $index === 1 ? 'selected' : '' }}>
                                        {{ $wallet->wallet_number }} — {{ $wallet->user?->name }} ({{ $wallet->currency }}){{ $wallet->status !== \App\Enums\WalletStatus::Active ? ' [' . strtoupper($wallet->status->value) . ']' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="transfer_amount" class="block text-xs font-semibold text-slate-700">Amount</label>
                            <div class="relative mt-1">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    id="transfer_amount"
                                    name="amount"
                                    placeholder="e.g. 250.00"
                                    required
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 pr-14 text-sm text-slate-900 shadow-2xs focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                />
                                <span id="amount-currency-badge" class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-slate-400">
                                    EGP
                                </span>
                            </div>
                        </div>

                        <div>
                            <label for="transfer_description" class="block text-xs font-semibold text-slate-700">Description (Optional)</label>
                            <input
                                type="text"
                                id="transfer_description"
                                name="description"
                                maxlength="255"
                                placeholder="e.g. Invoice payment #204"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            />
                        </div>

                        {{-- Server Fee Policy Estimate Notice --}}
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                            <div class="flex items-center justify-between">
                                <span>Estimated Fee ({{ $feeConfig['percentage'] }}%):</span>
                                <span id="est-fee" class="font-mono font-semibold text-slate-800">0.00</span>
                            </div>
                            <div class="mt-1 flex items-center justify-between border-t border-slate-200 pt-1 font-semibold text-slate-900">
                                <span>Estimated Total Debit:</span>
                                <span id="est-total" class="font-mono">0.00</span>
                            </div>
                            <p class="mt-1.5 text-[11px] text-slate-400">
                                * Authoritative fee calculation is enforced strictly on the server.
                            </p>
                        </div>

                        {{-- Idempotency Key Indicator --}}
                        <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-2 text-[11px] text-slate-500">
                            <span class="truncate">
                                Key: <code id="active-idempotency-key" class="font-mono text-slate-700"></code>
                            </span>
                            <button
                                type="button"
                                id="btn-regenerate-key"
                                class="ml-2 shrink-0 cursor-pointer font-semibold text-emerald-700 hover:text-emerald-600"
                                title="Generate a fresh Idempotency-Key"
                            >
                                Rotate
                            </button>
                        </div>

                        <button
                            type="submit"
                            id="btn-submit-transfer"
                            class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-500 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span id="btn-submit-text">Execute Instant Transfer</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Right Column: Selected Wallet Transaction History & Filters --}}
            <div class="lg:col-span-8">
                <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="border-b border-slate-200 p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-900">Ledger &amp; Transaction Audit Trail</h2>
                                    <span id="selected-wallet-badge" class="rounded-md bg-slate-900 px-2 py-0.5 font-mono text-xs font-semibold text-white">
                                        {{ $wallets->first()?->wallet_number ?? '—' }}
                                    </span>
                                </div>
                                <p id="selected-wallet-subtitle" class="mt-0.5 text-xs text-slate-500">
                                    Showing verified balance movements for {{ $wallets->first()?->user?->name ?? 'selected wallet' }}
                                </p>
                            </div>
                        </div>

                        {{-- Live Filter Controls --}}
                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
                            <div>
                                <label for="filter-type" class="block text-[11px] font-semibold uppercase text-slate-500">Type</label>
                                <select id="filter-type" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                    <option value="">All Types</option>
                                    <option value="deposit">Deposit</option>
                                    <option value="transfer_out">Transfer Out</option>
                                    <option value="transfer_in">Transfer In</option>
                                    <option value="transfer_fee">Transfer Fee</option>
                                </select>
                            </div>

                            <div>
                                <label for="filter-direction" class="block text-[11px] font-semibold uppercase text-slate-500">Direction</label>
                                <select id="filter-direction" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                    <option value="">All Directions</option>
                                    <option value="credit">Credit (+)</option>
                                    <option value="debit">Debit (-)</option>
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="filter-search" class="block text-[11px] font-semibold uppercase text-slate-500">Search Reference / Note</label>
                                <div class="mt-1 flex gap-2">
                                    <input
                                        type="text"
                                        id="filter-search"
                                        placeholder="TXN-... or description"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                    />
                                    <button
                                        type="button"
                                        id="btn-reset-filters"
                                        class="cursor-pointer rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100"
                                    >
                                        Reset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Transactions Table --}}
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Reference &amp; Date</th>
                                    <th class="px-4 py-3">Type</th>
                                    <th class="px-4 py-3">Counterparty / Note</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-4 py-3 text-right">Before &rarr; After</th>
                                </tr>
                            </thead>
                            <tbody id="transactions-tbody" class="divide-y divide-slate-100 bg-white">
                                @forelse ($initialRecentTransactions as $tx)
                                    <tr class="hover:bg-slate-50/80">
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <div class="font-mono font-semibold text-slate-800">{{ $tx->reference }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $tx->created_at?->format('Y-m-d H:i:s') }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $tx->direction->value === 'credit' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                {{ str_replace('_', ' ', strtoupper($tx->type->value)) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-slate-800">{{ $tx->description ?? '—' }}</div>
                                            @if ($tx->counterpartyWallet)
                                                <div class="text-[11px] text-slate-500">
                                                    Counterparty: {{ $tx->counterpartyWallet->wallet_number }} ({{ $tx->counterpartyWallet->user?->name }})
                                                </div>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono font-bold {{ $tx->direction->value === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $tx->direction->value === 'credit' ? '+' : '-' }}{{ number_format((float) $tx->amount, 2) }} {{ $tx->currency }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-[11px] text-slate-500">
                                            {{ number_format((float) $tx->balance_before, 2) }} &rarr; <span class="font-semibold text-slate-800">{{ number_format((float) $tx->balance_after, 2) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">
                                            No transactions recorded for this wallet yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination Footer --}}
                    <div class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs text-slate-600">
                        <span id="pagination-summary">Showing recent transactions</span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                id="btn-prev-page"
                                disabled
                                class="cursor-pointer rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Previous
                            </button>
                            <button
                                type="button"
                                id="btn-next-page"
                                disabled
                                class="cursor-pointer rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const feeConfig = @json($feeConfig);
    let walletsState = @json($walletsJson);
    let selectedWalletId = @json($initialWalletId);
    let currentPage = 1;
    let currentIdempotencyKey = generateUuid();

    const idempotencyKeyEl = document.getElementById('active-idempotency-key');
    const senderSelect = document.getElementById('sender_wallet_id');
    const receiverSelect = document.getElementById('receiver_wallet_id');
    const amountInput = document.getElementById('transfer_amount');
    const descInput = document.getElementById('transfer_description');
    const currencyBadge = document.getElementById('amount-currency-badge');
    const estFeeEl = document.getElementById('est-fee');
    const estTotalEl = document.getElementById('est-total');
    const feedbackEl = document.getElementById('transfer-feedback');
    const submitBtn = document.getElementById('btn-submit-transfer');
    const submitText = document.getElementById('btn-submit-text');
    const tbody = document.getElementById('transactions-tbody');
    const paginationSummary = document.getElementById('pagination-summary');
    const prevPageBtn = document.getElementById('btn-prev-page');
    const nextPageBtn = document.getElementById('btn-next-page');
    const filterType = document.getElementById('filter-type');
    const filterDirection = document.getElementById('filter-direction');
    const filterSearch = document.getElementById('filter-search');

    function generateUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'idem-' + Date.now() + '-' + Math.random().toString(36).substring(2, 11);
    }

    function rotateIdempotencyKey() {
        currentIdempotencyKey = generateUuid();
        idempotencyKeyEl.textContent = currentIdempotencyKey;
    }

    function formatMoney(value) {
        const num = Number.parseFloat(value || '0');
        return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function showToast(type, title, message) {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        const colors = type === 'success'
            ? 'border-emerald-500 bg-slate-900 text-white'
            : 'border-rose-500 bg-rose-950 text-white';

        toast.className = `rounded-xl border-l-4 p-4 shadow-lg transition-all duration-300 ${colors}`;
        toast.innerHTML = `
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold">${escapeHtml(title)}</p>
                    <p class="mt-1 text-xs text-slate-200">${escapeHtml(message)}</p>
                </div>
            </div>
        `;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 5500);
    }

    function updateFeePreview() {
        const sender = walletsState.find(w => Number(w.id) === Number(senderSelect.value));
        const currency = sender ? sender.currency : 'EGP';
        currencyBadge.textContent = currency;

        const val = Number.parseFloat(amountInput.value);
        if (!Number.isFinite(val) || val <= 0) {
            estFeeEl.textContent = `0.00 ${currency}`;
            estTotalEl.textContent = `0.00 ${currency}`;
            return;
        }

        const pct = Number.parseFloat(feeConfig.percentage);
        const minFee = Number.parseFloat(feeConfig.min_fee);
        const maxFee = Number.parseFloat(feeConfig.max_fee);
        let fee = Math.round((val * pct / 100 + Number.EPSILON) * 100) / 100;
        if (fee < minFee) fee = minFee;
        if (maxFee > 0 && fee > maxFee) fee = maxFee;
        const total = val + fee;

        estFeeEl.textContent = `${formatMoney(fee)} ${currency}`;
        estTotalEl.textContent = `${formatMoney(total)} ${currency}`;
    }

    async function refreshWallets() {
        const res = await fetch('/api/wallets', {
            headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) return;
        const json = await res.json();
        if (!json.success || !Array.isArray(json.data)) return;

        walletsState = json.data;

        let egpSum = 0;
        let usdSum = 0;

        walletsState.forEach(w => {
            const balEl = document.querySelector(`[data-wallet-balance="${w.id}"]`);
            if (balEl) {
                balEl.textContent = formatMoney(w.balance);
            }
            if (w.currency === 'EGP') egpSum += Number.parseFloat(w.balance);
            if (w.currency === 'USD') usdSum += Number.parseFloat(w.balance);
        });

        document.getElementById('kpi-egp-total').innerHTML = `${formatMoney(egpSum)} <span class="text-sm font-medium text-slate-500">EGP</span>`;
        document.getElementById('kpi-usd-total').innerHTML = `${formatMoney(usdSum)} <span class="text-sm font-medium text-slate-500">USD</span>`;

        const currentSender = senderSelect.value;
        const currentReceiver = receiverSelect.value;

        senderSelect.innerHTML = walletsState.map(w => {
            const statusTag = w.status !== 'active' ? ` [${w.status.toUpperCase()}]` : '';
            return `<option value="${w.id}" data-currency="${escapeHtml(w.currency)}">${escapeHtml(w.wallet_number)} — ${escapeHtml(w.owner?.name ?? '')} (${formatMoney(w.balance)} ${escapeHtml(w.currency)})${statusTag}</option>`;
        }).join('');

        receiverSelect.innerHTML = walletsState.map(w => {
            const statusTag = w.status !== 'active' ? ` [${w.status.toUpperCase()}]` : '';
            return `<option value="${w.id}">${escapeHtml(w.wallet_number)} — ${escapeHtml(w.owner?.name ?? '')} (${escapeHtml(w.currency)})${statusTag}</option>`;
        }).join('');

        senderSelect.value = currentSender;
        receiverSelect.value = currentReceiver;
        updateFeePreview();
    }

    async function loadTransactions(page = 1) {
        if (!selectedWalletId) return;
        currentPage = page;

        const params = new URLSearchParams({
            page: String(page),
            per_page: '10',
        });
        if (filterType.value) params.set('type', filterType.value);
        if (filterDirection.value) params.set('direction', filterDirection.value);
        if (filterSearch.value.trim()) params.set('search', filterSearch.value.trim());

        const res = await fetch(`/api/wallets/${selectedWalletId}/transactions?${params.toString()}`, {
            headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) return;
        const json = await res.json();
        if (!json.success) return;

        renderTransactions(json.data || [], json.meta || {});
    }

    function renderTransactions(rows, meta) {
        if (!rows.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">
                        No matching transactions found.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = rows.map(tx => {
                const isCredit = tx.direction === 'credit';
                const badgeClass = isCredit ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800';
                const amountClass = isCredit ? 'text-emerald-600' : 'text-rose-600';
                const sign = isCredit ? '+' : '-';
                const typeLabel = String(tx.type || '').replace(/_/g, ' ').toUpperCase();
                const dateLabel = tx.created_at ? new Date(tx.created_at).toLocaleString() : '';
                const counterpartyHtml = tx.counterparty_wallet
                    ? `<div class="text-[11px] text-slate-500">Counterparty: ${escapeHtml(tx.counterparty_wallet.wallet_number)} (${escapeHtml(tx.counterparty_wallet.owner_name ?? '')})</div>`
                    : '';

                return `
                    <tr class="hover:bg-slate-50/80">
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="font-mono font-semibold text-slate-800">${escapeHtml(tx.reference)}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(dateLabel)}</div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ${badgeClass}">
                                ${escapeHtml(typeLabel)}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">${escapeHtml(tx.description || '—')}</div>
                            ${counterpartyHtml}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono font-bold ${amountClass}">
                            ${sign}${formatMoney(tx.amount)} ${escapeHtml(tx.currency)}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-[11px] text-slate-500">
                            ${formatMoney(tx.balance_before)} &rarr; <span class="font-semibold text-slate-800">${formatMoney(tx.balance_after)}</span>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        if (meta && typeof meta.total === 'number') {
            const from = meta.from ?? 0;
            const to = meta.to ?? 0;
            paginationSummary.textContent = `Showing ${from}-${to} of ${meta.total} movements (Page ${meta.current_page} of ${meta.last_page})`;
            prevPageBtn.disabled = meta.current_page <= 1;
            nextPageBtn.disabled = meta.current_page >= meta.last_page;
        }
    }

    function selectWalletCard(walletId) {
        selectedWalletId = Number(walletId);
        document.querySelectorAll('[data-wallet-card]').forEach(card => {
            const isMatch = Number(card.getAttribute('data-wallet-card')) === selectedWalletId;
            card.classList.toggle('border-emerald-500', isMatch);
            card.classList.toggle('bg-emerald-50/30', isMatch);
            card.classList.toggle('ring-2', isMatch);
            card.classList.toggle('ring-emerald-500/20', isMatch);
            card.classList.toggle('border-slate-200', !isMatch);
            card.classList.toggle('bg-white', !isMatch);
        });

        const w = walletsState.find(item => Number(item.id) === selectedWalletId);
        if (w) {
            document.getElementById('selected-wallet-badge').textContent = w.wallet_number;
            document.getElementById('selected-wallet-subtitle').textContent =
                `Showing verified balance movements for ${w.owner?.name ?? w.wallet_number}`;
        }

        loadTransactions(1);
    }

    // Event bindings
    rotateIdempotencyKey();
    updateFeePreview();
    loadTransactions(1);

    document.getElementById('btn-regenerate-key').addEventListener('click', rotateIdempotencyKey);
    document.getElementById('btn-refresh-wallets').addEventListener('click', () => {
        refreshWallets();
        loadTransactions(currentPage);
    });

    document.getElementById('btn-open-transfer-modal').addEventListener('click', () => {
        const panel = document.getElementById('transfer-panel-card');
        panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        amountInput.focus();
    });

    document.querySelectorAll('[data-wallet-card]').forEach(card => {
        card.addEventListener('click', (e) => {
            const quickSendBtn = e.target.closest('[data-quick-send]');
            const walletId = Number(card.getAttribute('data-wallet-card'));
            selectWalletCard(walletId);

            if (quickSendBtn) {
                senderSelect.value = String(walletId);
                // Auto-pick a different receiver if equal
                if (Number(receiverSelect.value) === walletId) {
                    const alt = walletsState.find(w => Number(w.id) !== walletId && w.status === 'active');
                    if (alt) receiverSelect.value = String(alt.id);
                }
                rotateIdempotencyKey();
                updateFeePreview();
                document.getElementById('transfer-panel-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
                amountInput.focus();
            }
        });
    });

    [senderSelect, receiverSelect, amountInput, descInput].forEach(el => {
        el.addEventListener('input', () => {
            updateFeePreview();
        });
        el.addEventListener('change', () => {
            rotateIdempotencyKey();
            updateFeePreview();
        });
    });

    [filterType, filterDirection].forEach(el => {
        el.addEventListener('change', () => loadTransactions(1));
    });

    let searchTimer = null;
    filterSearch.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadTransactions(1), 280);
    });

    document.getElementById('btn-reset-filters').addEventListener('click', () => {
        filterType.value = '';
        filterDirection.value = '';
        filterSearch.value = '';
        loadTransactions(1);
    });

    prevPageBtn.addEventListener('click', () => {
        if (currentPage > 1) loadTransactions(currentPage - 1);
    });

    nextPageBtn.addEventListener('click', () => {
        loadTransactions(currentPage + 1);
    });

    // Seamless AJAX Transfer Submission
    document.getElementById('transfer-form').addEventListener('submit', async (e) => {
        e.preventDefault();

        submitBtn.disabled = true;
        submitText.textContent = 'Processing Transfer...';
        feedbackEl.classList.add('hidden');

        const payload = {
            sender_wallet_id: Number(senderSelect.value),
            receiver_wallet_id: Number(receiverSelect.value),
            amount: amountInput.value,
            description: descInput.value.trim() || null,
        };

        try {
            const response = await fetch('/api/transfers', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Idempotency-Key': currentIdempotencyKey,
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                const errMsg = result?.error?.message || 'Transfer could not be completed.';
                const detailsObj = result?.error?.details || {};
                let extraHtml = '';

                if (typeof detailsObj === 'object' && detailsObj !== null) {
                    const flatMessages = Object.values(detailsObj).flat().filter(v => typeof v === 'string');
                    if (flatMessages.length > 0 && !result?.error?.code?.startsWith('INSUFFICIENT')) {
                        extraHtml = `<ul class="mt-1.5 list-disc pl-4 text-[11px]">${flatMessages.map(m => `<li>${escapeHtml(m)}</li>`).join('')}</ul>`;
                    }
                }

                feedbackEl.className = 'mb-4 rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800';
                feedbackEl.innerHTML = `
                    <p class="font-bold">Transfer Rejected (${escapeHtml(result?.error?.code || String(response.status))})</p>
                    <p class="mt-1">${escapeHtml(errMsg)}</p>
                    ${extraHtml}
                `;
                feedbackEl.classList.remove('hidden');
                showToast('error', 'Transfer Failed', errMsg);
                return;
            }

            const summary = result.data.transfer;
            const newSenderBalance = result.data.updated_sender_balance;
            const replayBadge = result.idempotent_replay ? ' [Idempotent Replay]' : '';

            feedbackEl.className = 'mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-900';
            feedbackEl.innerHTML = `
                <p class="font-bold text-emerald-800">Transfer Completed${escapeHtml(replayBadge)} — ${escapeHtml(summary.reference)}</p>
                <div class="mt-1.5 space-y-0.5 text-[11px] text-emerald-800">
                    <div>Amount Sent: <strong>${formatMoney(summary.amount)} ${escapeHtml(summary.currency)}</strong></div>
                    <div>Server Fee Applied: <strong>${formatMoney(summary.applied_fee)} ${escapeHtml(summary.currency)}</strong></div>
                    <div>Total Deducted: <strong>${formatMoney(summary.total_deducted)} ${escapeHtml(summary.currency)}</strong></div>
                    <div>Updated Sender Balance: <strong>${formatMoney(newSenderBalance)} ${escapeHtml(summary.currency)}</strong></div>
                </div>
            `;
            feedbackEl.classList.remove('hidden');

            showToast(
                'success',
                `Transfer ${summary.reference} Executed`,
                `Sent ${formatMoney(summary.amount)} ${summary.currency} (Fee: ${formatMoney(summary.applied_fee)} ${summary.currency}).`
            );

            amountInput.value = '';
            descInput.value = '';
            rotateIdempotencyKey();

            await refreshWallets();
            selectWalletCard(payload.sender_wallet_id);
        } catch (networkErr) {
            feedbackEl.className = 'mb-4 rounded-lg border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800';
            feedbackEl.textContent = 'Network error occurred. Safely retry using the same Idempotency-Key.';
            feedbackEl.classList.remove('hidden');
            showToast('error', 'Network Error', 'You can safely click submit again; Idempotency-Key prevents duplicate charges.');
        } finally {
            submitBtn.disabled = false;
            submitText.textContent = 'Execute Instant Transfer';
        }
    });
});
</script>
@endpush
