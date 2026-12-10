@extends('layouts.app')

@section('content')
<div class="ledger-shell min-h-screen bg-[#111315] text-[#141619]">
    <aside class="ledger-rail" aria-label="System command rail">
        <div>
            <div class="ledger-brand">
                <span class="ledger-brand-mark">R</span>
                <div>
                    <div class="ledger-brand-name">RQMMYAT</div>
                    <div class="ledger-brand-sub">LEDGER OBSERVATORY</div>
                </div>
            </div>
            <div class="ledger-core-status"><span class="telemetry-dot"></span><span>CORE ONLINE</span><span class="acid-mark">ACID</span></div>
            <nav class="ledger-nav" aria-label="Console navigation">
                <a class="active" href="#platform-pulse"><span>◈</span> Overview <i></i></a>
                <a href="#wallet-observatory"><span>▣</span> Wallet Observatory</a>
                <a href="#transfer-operations"><span>⇄</span> Transfer Operations</a>
                <a href="#ledger-audit"><span>▤</span> Ledger &amp; Audit</a>
                <a href="#transfer-analytics"><span>⌁</span> Analytics</a>
                <a href="#system-health"><span>◌</span> System Health</a>
            </nav>
        </div>
        <div class="ledger-rail-footer"><span class="telemetry-dot"></span><span>LOCAL CONSOLE</span><code>v1.0</code></div>
    </aside>
    <div class="ledger-workspace">
    {{-- Crisp Light Mode Top Header --}}
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 font-bold text-white shadow-xs">
                    R
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-lg font-bold tracking-tight text-slate-900 sm:text-xl">
                            RQMMYAT Wallet &amp; Instant Transfer System
                        </h1>
                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                            {{ number_format($systemSummary['total_wallets']) }} Accounts Scale
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">
                        Enterprise P2P Ledger &bull; Server-Side Fee Engine &bull; ACID Row-Locked &amp; Idempotency Protected
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-600">
                    <span class="font-semibold text-emerald-700">Server Fee:</span>
                    {{ $feeConfig['percentage'] }}% (Min {{ $feeConfig['min_fee'] }} / Max {{ $feeConfig['max_fee'] }})
                </div>
                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-2xs">
                    <input type="checkbox" id="toggle-live-poll" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                    <span>Live Auto-Sync (4s)</span>
                </label>
                <button
                    type="button"
                    id="btn-open-transfer-modal"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-500"
                >
                    + New Instant Transfer
                </button>
            </div>
        </div>
    </header>

    {{-- Toast Notification Container --}}
    <div id="toast-container" class="fixed right-4 top-4 z-50 flex max-w-md flex-col gap-2"></div>

    <main class="ledger-main mx-auto max-w-[1480px] space-y-8 px-4 pt-6 sm:px-6 lg:px-8">
        {{-- Global Platform Scale Strip --}}
        <section id="platform-pulse" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Provisioned Accounts</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p id="kpi-total-wallets" class="text-2xl font-bold text-slate-900">{{ number_format($systemSummary['total_wallets']) }}</p>
                    <div class="flex gap-1.5 text-[11px] font-semibold">
                        <span id="kpi-active-wallets" class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-emerald-700">
                            {{ number_format($systemSummary['active_wallets']) }} Active
                        </span>
                        <span id="kpi-frozen-wallets" class="rounded-full bg-amber-50 px-2.5 py-0.5 text-amber-700">
                            {{ number_format($systemSummary['frozen_wallets']) }} Frozen
                        </span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total EGP Platform Liquidity</p>
                <p id="kpi-egp-total" class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format((float) $systemSummary['egp_liquidity'], 2) }}
                    <span class="text-xs font-semibold text-slate-500">EGP</span>
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total USD Platform Liquidity</p>
                <p id="kpi-usd-total" class="mt-2 text-2xl font-bold text-slate-900">
                    {{ number_format((float) $systemSummary['usd_liquidity'], 2) }}
                    <span class="text-xs font-semibold text-slate-500">USD</span>
                </p>
            </div>
        </section>

        {{-- Time-Windowed Transfer Volume & Fee Analytics (Hour / Day / Week / Month) --}}
        <section id="transfer-analytics" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex flex-col gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Transfer Activity, Volume &amp; Fee Revenue Analytics</h2>
                    <p class="text-xs text-slate-500">Real-time financial telemetry across hourly, daily, weekly, and monthly windows.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select id="analytics-currency" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700">
                        <option value="EGP" selected>EGP Analytics</option>
                        <option value="USD">USD Analytics</option>
                    </select>

                    <div id="period-tabs" class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 text-xs font-semibold">
                        <button type="button" data-period="hour" class="period-btn cursor-pointer rounded-lg px-3 py-1 text-slate-600 transition">Last Hour</button>
                        <button type="button" data-period="day" class="period-btn cursor-pointer rounded-lg bg-white px-3 py-1 text-emerald-700 shadow-2xs transition">Today (24h)</button>
                        <button type="button" data-period="week" class="period-btn cursor-pointer rounded-lg px-3 py-1 text-slate-600 transition">Week (7d)</button>
                        <button type="button" data-period="month" class="period-btn cursor-pointer rounded-lg px-3 py-1 text-slate-600 transition">Month (30d)</button>
                    </div>
                </div>
            </div>

            {{-- Selected Period Big Metrics --}}
            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <p id="an-period-label" class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        {{ $analytics['selected_summary']['label'] }} — Transfers
                    </p>
                    <p id="an-count" class="mt-1.5 text-2xl font-bold text-slate-900">
                        {{ number_format($analytics['selected_summary']['transfers_count']) }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Completed P2P transactions</p>
                </div>

                <div class="rounded-xl border border-sky-200 bg-sky-50/50 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-700">Money Transferred (Principal)</p>
                    <p id="an-volume" class="mt-1.5 text-2xl font-bold text-sky-950">
                        {{ number_format((float) $analytics['selected_summary']['transferred_volume'], 2) }}
                        <span class="text-xs font-semibold text-sky-700">{{ $analytics['currency'] }}</span>
                    </p>
                    <p class="mt-0.5 text-[11px] text-sky-700/80">
                        Avg Transfer: <span id="an-avg" class="font-mono font-semibold">{{ number_format((float) $analytics['selected_summary']['average_transfer_amount'], 2) }}</span>
                    </p>
                </div>

                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Platform Fees Collected</p>
                    <p id="an-fees" class="mt-1.5 text-2xl font-bold text-emerald-950">
                        {{ number_format((float) $analytics['selected_summary']['fees_collected'], 2) }}
                        <span class="text-xs font-semibold text-emerald-700">{{ $analytics['currency'] }}</span>
                    </p>
                    <p class="mt-0.5 text-[11px] text-emerald-700/80">100% server-calculated fee revenue</p>
                </div>

                <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Gross Total Deducted</p>
                    <p id="an-gross" class="mt-1.5 text-2xl font-bold text-indigo-950">
                        {{ number_format((float) $analytics['selected_summary']['gross_total_deducted'], 2) }}
                        <span class="text-xs font-semibold text-indigo-700">{{ $analytics['currency'] }}</span>
                    </p>
                    <p class="mt-0.5 text-[11px] text-indigo-700/80">Principal + applied fees combined</p>
                </div>
            </div>

            {{-- 4-Horizon Quick Comparison Bar (Hour vs Day vs Week vs Month) --}}
            <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3 text-xs lg:grid-cols-4" id="all-periods-strip">
                @foreach (['hour' => 'Last Hour', 'day' => 'Today (24h)', 'week' => 'Last 7 Days', 'month' => 'Last 30 Days'] as $pKey => $pTitle)
                    @php $slot = $analytics['periods_overview'][$pKey]; @endphp
                    <div class="rounded-lg bg-white p-2.5 shadow-2xs border border-slate-200/70">
                        <div class="flex items-center justify-between font-semibold text-slate-700">
                            <span>{{ $pTitle }}</span>
                            <span data-ov-count="{{ $pKey }}" class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-800">{{ number_format($slot['transfers_count']) }} tx</span>
                        </div>
                        <div class="mt-1.5 flex items-baseline justify-between text-[11px] text-slate-500">
                            <span>Vol: <strong data-ov-vol="{{ $pKey }}" class="font-mono text-slate-800">{{ number_format((float) $slot['transferred_volume'], 2) }}</strong></span>
                            <span>Fees: <strong data-ov-fee="{{ $pKey }}" class="font-mono text-emerald-700">{{ number_format((float) $slot['fees_collected'], 2) }}</strong></span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Time-Bucket Visual Bar Chart --}}
            <div class="mt-5">
                <div class="mb-2 flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-700">Transfer Volume Distribution Over Selected Window</span>
                    <span id="chart-max-label" class="font-mono text-[11px] text-slate-400"></span>
                </div>
                <div id="analytics-chart" class="flex h-32 items-end gap-1.5 rounded-xl border border-slate-200 bg-slate-50/80 px-3 pb-2 pt-4"></div>
            </div>
        </section>

        {{-- 1,000,000-Account Paginated & Searchable Wallet Explorer --}}
        <section id="wallet-observatory" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Account &amp; Wallet Explorer</h2>
                    <p id="wallets-meta-label" class="text-xs text-slate-500">
                        Browsing page {{ $walletsMeta['current_page'] }} of {{ number_format($walletsMeta['last_page']) }} ({{ number_format($walletsMeta['total']) }} total wallets)
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <input
                        type="text"
                        id="wallet-search-input"
                        placeholder="Search ID (e.g. 542819), WLT-..., or Name"
                        class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-emerald-500 focus:outline-none"
                    />
                    <select id="wallet-filter-currency" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                        <option value="">All Currencies</option>
                        <option value="EGP">EGP</option>
                        <option value="USD">USD</option>
                    </select>
                    <select id="wallet-filter-status" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                        <option value="">All Statuses</option>
                        <option value="active">Active</option>
                        <option value="frozen">Frozen</option>
                    </select>
                    <button
                        type="button"
                        id="btn-random-wallets"
                        class="cursor-pointer rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"
                    >
                        Sample Random Accounts
                    </button>
                    <div class="inline-flex items-center gap-1">
                        <button type="button" id="btn-wallets-prev" class="cursor-pointer rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40">&larr; Prev</button>
                        <button type="button" id="btn-wallets-next" class="cursor-pointer rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40">Next &rarr;</button>
                    </div>
                </div>
            </div>

            <div id="wallets-grid" class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($wallets as $wallet)
                    @php
                        $isSelected = $wallet->id === $initialWalletId;
                        $isActive = $wallet->status === \App\Enums\WalletStatus::Active;
                    @endphp
                    <div
                        data-wallet-card="{{ $wallet->id }}"
                        class="wallet-card cursor-pointer rounded-xl border p-4 transition {{ $isSelected ? 'border-emerald-500 bg-emerald-50/30 ring-2 ring-emerald-500/15' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700">#{{ $wallet->id }}</span>
                                    <span class="truncate font-mono text-[11px] font-semibold text-slate-500">{{ $wallet->wallet_number }}</span>
                                </div>
                                <h3 class="mt-1 truncate text-sm font-bold text-slate-900">{{ $wallet->user?->name ?? 'Account Holder' }}</h3>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $isActive ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ ucfirst($wallet->status->value) }}
                            </span>
                        </div>

                        <div class="mt-3 border-t border-slate-100 pt-3">
                            <p class="text-[10px] font-semibold uppercase text-slate-400">Live Balance</p>
                            <p class="mt-0.5 font-mono text-base font-bold text-slate-900">
                                {{ number_format((float) $wallet->balance, 2) }}
                                <span class="text-xs font-semibold text-slate-500">{{ $wallet->currency }}</span>
                            </p>
                            <div class="mt-2.5 flex gap-1.5">
                                <button type="button" data-pick-sender="{{ $wallet->id }}" class="flex-1 cursor-pointer rounded-md bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-500">
                                    Set Sender
                                </button>
                                <button type="button" data-pick-receiver="{{ $wallet->id }}" class="flex-1 cursor-pointer rounded-md border border-slate-300 bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                    Set Receiver
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Bottom Grid: Instant P2P Transfer Form (Any ID 1..1,000,000) + Selected Wallet Audit Trail --}}
        <section id="transfer-operations" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Left 4 Cols: 1M-Scale Transfer Form --}}
            <div class="lg:col-span-4">
                <div id="transfer-panel-card" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Instant P2P Transfer</h2>
                            <p class="text-xs text-slate-500">Transfer between any Wallet IDs (1 &ndash; {{ number_format($systemSummary['total_wallets']) }}).</p>
                        </div>
                        <span class="rounded-md bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700">ZERO RELOAD</span>
                    </div>

                    <div id="transfer-feedback" class="mb-4 hidden rounded-xl border p-3.5 text-xs"></div>

                    <form id="transfer-form" class="space-y-4" novalidate>
                        <div>
                            <label for="sender_wallet_id" class="block text-xs font-semibold text-slate-700">Sender Wallet ID</label>
                            <input
                                type="number"
                                min="1"
                                id="sender_wallet_id"
                                value="1"
                                required
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            />
                            <p id="sender-lookup-preview" class="mt-1 text-[11px] text-slate-500">Loading wallet #1...</p>
                        </div>

                        <div>
                            <label for="receiver_wallet_id" class="block text-xs font-semibold text-slate-700">Receiver Wallet ID</label>
                            <input
                                type="number"
                                min="1"
                                id="receiver_wallet_id"
                                value="2"
                                required
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            />
                            <p id="receiver-lookup-preview" class="mt-1 text-[11px] text-slate-500">Loading wallet #2...</p>
                        </div>

                        <div>
                            <label for="transfer_amount" class="block text-xs font-semibold text-slate-700">Amount</label>
                            <div class="relative mt-1">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    id="transfer_amount"
                                    placeholder="e.g. 250.00"
                                    required
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 pr-14 font-mono text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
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
                                maxlength="255"
                                placeholder="e.g. Instant P2P transfer"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            />
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                            <div class="flex items-center justify-between">
                                <span>Estimated Fee ({{ $feeConfig['percentage'] }}%):</span>
                                <span id="est-fee" class="font-mono font-semibold text-slate-800">0.00 EGP</span>
                            </div>
                            <div class="mt-1 flex items-center justify-between border-t border-slate-200 pt-1 font-semibold text-slate-900">
                                <span>Estimated Total Debit:</span>
                                <span id="est-total" class="font-mono">0.00 EGP</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-[11px] text-slate-500">
                            <span class="truncate">Key: <code id="active-idempotency-key" class="font-mono text-slate-700"></code></span>
                            <button type="button" id="btn-regenerate-key" class="ml-2 shrink-0 cursor-pointer font-semibold text-emerald-700 hover:text-emerald-600">Rotate</button>
                        </div>

                        <button
                            type="submit"
                            id="btn-submit-transfer"
                            class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-500 disabled:opacity-60"
                        >
                            <span id="btn-submit-text">Execute Instant Transfer</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Right 8 Cols: Selected Wallet Ledger Audit Trail --}}
            <div class="lg:col-span-8">
                <div id="ledger-audit" class="rounded-2xl border border-slate-200 bg-white shadow-2xs">
                    <div class="border-b border-slate-200 p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-900">Ledger &amp; Transaction Audit Trail</h2>
                                    <span id="selected-wallet-badge" class="rounded-md bg-emerald-600 px-2 py-0.5 font-mono text-xs font-semibold text-white">
                                        {{ $wallets->first()?->wallet_number ?? '—' }}
                                    </span>
                                </div>
                                <p id="selected-wallet-subtitle" class="mt-0.5 text-xs text-slate-500">
                                    Showing verified balance movements for Wallet #{{ $initialWalletId }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-500">Type</label>
                                <select id="filter-type" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                    <option value="">All Types</option>
                                    <option value="deposit">Deposit</option>
                                    <option value="transfer_out">Transfer Out</option>
                                    <option value="transfer_in">Transfer In</option>
                                    <option value="transfer_fee">Transfer Fee</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-500">Direction</label>
                                <select id="filter-direction" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                    <option value="">All Directions</option>
                                    <option value="credit">Credit (+)</option>
                                    <option value="debit">Debit (-)</option>
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-slate-500">Search Reference / Note</label>
                                <div class="mt-1 flex gap-2">
                                    <input type="text" id="filter-search" placeholder="TXN-... or description" class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800" />
                                    <button type="button" id="btn-reset-filters" class="cursor-pointer rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100">Reset</button>
                                </div>
                            </div>
                        </div>
                    </div>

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
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">Loading ledger movements...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-xs text-slate-600">
                        <span id="pagination-summary">Showing recent transactions</span>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btn-prev-page" disabled class="cursor-pointer rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-40">Previous</button>
                            <button type="button" id="btn-next-page" disabled class="cursor-pointer rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-40">Next</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const feeConfig = @json($feeConfig);
    let initialAnalytics = @json($analytics);
    let walletsMeta = @json($walletsMeta);
    let walletsPage = walletsMeta.current_page || 1;
    let selectedWalletId = @json($initialWalletId) || 1;
    let txPage = 1;
    let activePeriod = 'day';
    let senderCurrency = 'EGP';
    let currentIdempotencyKey = generateUuid();

    const senderInput = document.getElementById('sender_wallet_id');
    const receiverInput = document.getElementById('receiver_wallet_id');
    const senderPreview = document.getElementById('sender-lookup-preview');
    const receiverPreview = document.getElementById('receiver-lookup-preview');
    const amountInput = document.getElementById('transfer_amount');
    const descInput = document.getElementById('transfer_description');
    const currencyBadge = document.getElementById('amount-currency-badge');
    const estFeeEl = document.getElementById('est-fee');
    const estTotalEl = document.getElementById('est-total');
    const feedbackEl = document.getElementById('transfer-feedback');
    const submitBtn = document.getElementById('btn-submit-transfer');
    const submitText = document.getElementById('btn-submit-text');

    function generateUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
        return 'idem-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
    }

    function rotateKey() {
        currentIdempotencyKey = generateUuid();
        document.getElementById('active-idempotency-key').textContent = currentIdempotencyKey;
    }

    function fmtMoney(v) {
        const num = Number.parseFloat(v || 0);
        return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function fmtInt(v) {
        return Number(v || 0).toLocaleString('en-US');
    }

    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    }

    function showToast(type, title, msg) {
        const c = document.getElementById('toast-container');
        const el = document.createElement('div');
        const cls = type === 'success'
            ? 'border-emerald-500 bg-white text-slate-900'
            : 'border-rose-500 bg-white text-slate-900';
        el.className = `rounded-xl border border-l-4 p-4 shadow-lg ${cls}`;
        el.innerHTML = `<p class="text-xs font-bold">${esc(title)}</p><p class="mt-0.5 text-xs text-slate-600">${esc(msg)}</p>`;
        c.appendChild(el);
        setTimeout(() => el.remove(), 4500);
    }

    // Render Time-Bucket Bar Chart & Period Analytics
    function renderAnalytics(data, sysSummary = null) {
        if (sysSummary) {
            document.getElementById('kpi-total-wallets').textContent = fmtInt(sysSummary.total_wallets);
            document.getElementById('kpi-active-wallets').textContent = `${fmtInt(sysSummary.active_wallets)} Active`;
            document.getElementById('kpi-frozen-wallets').textContent = `${fmtInt(sysSummary.frozen_wallets)} Frozen`;
            document.getElementById('kpi-egp-total').innerHTML = `${fmtMoney(sysSummary.egp_liquidity)} <span class="text-xs font-semibold text-slate-500">EGP</span>`;
            document.getElementById('kpi-usd-total').innerHTML = `${fmtMoney(sysSummary.usd_liquidity)} <span class="text-xs font-semibold text-slate-500">USD</span>`;
        }

        const s = data.selected_summary;
        const cur = data.currency;
        document.getElementById('an-period-label').textContent = `${s.label} — Transfers`;
        document.getElementById('an-count').textContent = fmtInt(s.transfers_count);
        document.getElementById('an-volume').innerHTML = `${fmtMoney(s.transferred_volume)} <span class="text-xs font-semibold text-sky-700">${esc(cur)}</span>`;
        document.getElementById('an-avg').textContent = `${fmtMoney(s.average_transfer_amount)} ${cur}`;
        document.getElementById('an-fees').innerHTML = `${fmtMoney(s.fees_collected)} <span class="text-xs font-semibold text-emerald-700">${esc(cur)}</span>`;
        document.getElementById('an-gross').innerHTML = `${fmtMoney(s.gross_total_deducted)} <span class="text-xs font-semibold text-indigo-700">${esc(cur)}</span>`;

        const ov = data.periods_overview || {};
        ['hour', 'day', 'week', 'month'].forEach(k => {
            if (!ov[k]) return;
            const cEl = document.querySelector(`[data-ov-count="${k}"]`);
            const vEl = document.querySelector(`[data-ov-vol="${k}"]`);
            const fEl = document.querySelector(`[data-ov-fee="${k}"]`);
            if (cEl) cEl.textContent = `${fmtInt(ov[k].transfers_count)} tx`;
            if (vEl) vEl.textContent = fmtMoney(ov[k].transferred_volume);
            if (fEl) fEl.textContent = fmtMoney(ov[k].fees_collected);
        });

        const series = data.series || [];
        const maxVol = Math.max(1, ...series.map(b => Number.parseFloat(b.transferred_volume || 0)));
        document.getElementById('chart-max-label').textContent = `Peak Bucket: ${fmtMoney(maxVol)} ${cur}`;

        const chartEl = document.getElementById('analytics-chart');
        chartEl.innerHTML = series.map(b => {
            const vol = Number.parseFloat(b.transferred_volume || 0);
            const heightPct = vol > 0 ? Math.max(8, Math.round((vol / maxVol) * 100)) : 3;
            const barColor = vol > 0 ? 'bg-emerald-500 hover:bg-emerald-600' : 'bg-slate-200';
            const tip = `${b.label}: ${b.transfers_count} transfers | Volume: ${fmtMoney(b.transferred_volume)} ${cur} | Fees: ${fmtMoney(b.fees_collected)} ${cur}`;
            return `
                <div class="group flex h-full flex-1 flex-col items-center justify-end" title="${esc(tip)}">
                    <div class="w-full rounded-t-md transition-all ${barColor}" style="height: ${heightPct}%"></div>
                    <span class="mt-1 hidden truncate text-[9px] text-slate-500 sm:block">${esc(b.label)}</span>
                </div>
            `;
        }).join('');
    }

    async function loadAnalytics() {
        const cur = document.getElementById('analytics-currency').value;
        const res = await fetch(`/api/transfers/analytics?period=${encodeURIComponent(activePeriod)}&currency=${encodeURIComponent(cur)}`, {
            headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) return;
        const json = await res.json();
        if (json.success) {
            renderAnalytics(json.data.analytics, json.data.system_summary);
        }
    }

    async function loadWalletsExplorer(page = 1, randomSample = false) {
        walletsPage = page;
        const params = new URLSearchParams();
        if (randomSample) {
            params.set('sample', 'random');
            params.set('limit', '12');
        } else {
            params.set('page', String(page));
            params.set('per_page', '12');
            const s = document.getElementById('wallet-search-input').value.trim();
            const cur = document.getElementById('wallet-filter-currency').value;
            const st = document.getElementById('wallet-filter-status').value;
            if (s) params.set('search', s);
            if (cur) params.set('currency', cur);
            if (st) params.set('status', st);
        }

        const res = await fetch(`/api/wallets?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const json = await res.json();
        if (!json.success) return;

        renderWalletsGrid(json.data || [], json.meta || null, randomSample);
    }

    function renderWalletsGrid(rows, meta, isRandomSample) {
        const grid = document.getElementById('wallets-grid');
        if (!rows.length) {
            grid.innerHTML = `<div class="col-span-full py-8 text-center text-sm text-slate-400">No matching accounts found.</div>`;
        } else {
            grid.innerHTML = rows.map(w => {
                const isSel = Number(w.id) === Number(selectedWalletId);
                const isAct = w.status === 'active';
                const cardCls = isSel
                    ? 'border-emerald-500 bg-emerald-50/30 ring-2 ring-emerald-500/15'
                    : 'border-slate-200 bg-white hover:border-slate-300';
                const badgeCls = isAct ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800';

                return `
                    <div data-wallet-card="${w.id}" class="wallet-card cursor-pointer rounded-xl border p-4 transition ${cardCls}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700">#${w.id}</span>
                                    <span class="truncate font-mono text-[11px] font-semibold text-slate-500">${esc(w.wallet_number)}</span>
                                </div>
                                <h3 class="mt-1 truncate text-sm font-bold text-slate-900">${esc(w.owner?.name || 'Account Holder')}</h3>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${badgeCls}">
                                ${esc(w.status.charAt(0).toUpperCase() + w.status.slice(1))}
                            </span>
                        </div>
                        <div class="mt-3 border-t border-slate-100 pt-3">
                            <p class="text-[10px] font-semibold uppercase text-slate-400">Live Balance</p>
                            <p class="mt-0.5 font-mono text-base font-bold text-slate-900">
                                ${fmtMoney(w.balance)} <span class="text-xs font-semibold text-slate-500">${esc(w.currency)}</span>
                            </p>
                            <div class="mt-2.5 flex gap-1.5">
                                <button type="button" data-pick-sender="${w.id}" class="flex-1 cursor-pointer rounded-md bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-500">Set Sender</button>
                                <button type="button" data-pick-receiver="${w.id}" class="flex-1 cursor-pointer rounded-md border border-slate-300 bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">Set Receiver</button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        if (isRandomSample) {
            document.getElementById('wallets-meta-label').textContent = `Showing 12 randomly sampled accounts across the platform`;
            document.getElementById('btn-wallets-prev').disabled = false;
            document.getElementById('btn-wallets-next').disabled = false;
        } else if (meta) {
            walletsMeta = meta;
            document.getElementById('wallets-meta-label').textContent = `Browsing page ${fmtInt(meta.current_page)} of ${fmtInt(meta.last_page)} (${fmtInt(meta.total)} matching wallets)`;
            document.getElementById('btn-wallets-prev').disabled = meta.current_page <= 1;
            document.getElementById('btn-wallets-next').disabled = meta.current_page >= meta.last_page;
        }
    }

    async function lookupWalletPreview(idValue, targetEl, isSender = false) {
        const id = Number.parseInt(idValue, 10);
        if (!Number.isFinite(id) || id < 1) {
            targetEl.textContent = 'Enter a valid Wallet ID';
            targetEl.className = 'mt-1 text-[11px] text-rose-600';
            return;
        }
        const res = await fetch(`/api/wallets/${id}`, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) {
            targetEl.textContent = `Wallet #${id} not found`;
            targetEl.className = 'mt-1 text-[11px] text-rose-600';
            return;
        }
        const json = await res.json();
        const w = json.data;
        if (isSender) {
            senderCurrency = w.currency;
            updateFeePreview();
        }
        const statusTag = w.status !== 'active' ? ` [${w.status.toUpperCase()}]` : '';
        targetEl.textContent = `${w.wallet_number} — ${w.owner?.name || ''} • Balance: ${fmtMoney(w.balance)} ${w.currency}${statusTag}`;
        targetEl.className = w.status === 'active' ? 'mt-1 text-[11px] font-medium text-emerald-700' : 'mt-1 text-[11px] font-medium text-amber-700';
    }

    function updateFeePreview() {
        currencyBadge.textContent = senderCurrency;
        const val = Number.parseFloat(amountInput.value);
        if (!Number.isFinite(val) || val <= 0) {
            estFeeEl.textContent = `0.00 ${senderCurrency}`;
            estTotalEl.textContent = `0.00 ${senderCurrency}`;
            return;
        }
        const pct = Number.parseFloat(feeConfig.percentage);
        const minFee = Number.parseFloat(feeConfig.min_fee);
        const maxFee = Number.parseFloat(feeConfig.max_fee);
        let fee = Math.round((val * pct / 100 + Number.EPSILON) * 100) / 100;
        if (fee < minFee) fee = minFee;
        if (maxFee > 0 && fee > maxFee) fee = maxFee;
        estFeeEl.textContent = `${fmtMoney(fee)} ${senderCurrency}`;
        estTotalEl.textContent = `${fmtMoney(val + fee)} ${senderCurrency}`;
    }

    async function loadTransactions(page = 1) {
        if (!selectedWalletId) return;
        txPage = page;
        const params = new URLSearchParams({ page: String(page), per_page: '10' });
        const t = document.getElementById('filter-type').value;
        const d = document.getElementById('filter-direction').value;
        const s = document.getElementById('filter-search').value.trim();
        if (t) params.set('type', t);
        if (d) params.set('direction', d);
        if (s) params.set('search', s);

        const [walletRes, txRes] = await Promise.all([
            fetch(`/api/wallets/${selectedWalletId}`, { headers: { 'Accept': 'application/json' } }),
            fetch(`/api/wallets/${selectedWalletId}/transactions?${params.toString()}`, { headers: { 'Accept': 'application/json' } }),
        ]);

        if (walletRes.ok) {
            const wj = await walletRes.json();
            if (wj.success) {
                document.getElementById('selected-wallet-badge').textContent = `${wj.data.wallet_number} (#${wj.data.id})`;
                document.getElementById('selected-wallet-subtitle').textContent =
                    `${wj.data.owner?.name || ''} • Live Balance: ${fmtMoney(wj.data.balance)} ${wj.data.currency}`;
            }
        }

        if (!txRes.ok) return;
        const json = await txRes.json();
        const rows = json.data || [];
        const meta = json.meta || {};
        const tbody = document.getElementById('transactions-tbody');

        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">No transactions recorded for this wallet yet.</td></tr>`;
        } else {
            tbody.innerHTML = rows.map(tx => {
                const isCredit = tx.direction === 'credit';
                const badge = isCredit ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800';
                const amtCls = isCredit ? 'text-emerald-600' : 'text-rose-600';
                const sign = isCredit ? '+' : '-';
                const cp = tx.counterparty_wallet
                    ? `<div class="text-[11px] text-slate-500">Counterparty: ${esc(tx.counterparty_wallet.wallet_number)} (${esc(tx.counterparty_wallet.owner_name || '')})</div>`
                    : '';
                return `
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="font-mono font-semibold text-slate-800">${esc(tx.reference)}</div>
                            <div class="text-[11px] text-slate-400">${esc(tx.created_at ? new Date(tx.created_at).toLocaleString() : '')}</div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ${badge}">${esc(String(tx.type).replace(/_/g, ' ').toUpperCase())}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">${esc(tx.description || '—')}</div>
                            ${cp}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono font-bold ${amtCls}">${sign}${fmtMoney(tx.amount)} ${esc(tx.currency)}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-[11px] text-slate-500">${fmtMoney(tx.balance_before)} &rarr; <span class="font-semibold text-slate-800">${fmtMoney(tx.balance_after)}</span></td>
                    </tr>
                `;
            }).join('');
        }

        document.getElementById('pagination-summary').textContent =
            `Showing ${meta.from ?? 0}-${meta.to ?? 0} of ${fmtInt(meta.total ?? 0)} movements (Page ${meta.current_page ?? 1} of ${meta.last_page ?? 1})`;
        document.getElementById('btn-prev-page').disabled = (meta.current_page ?? 1) <= 1;
        document.getElementById('btn-next-page').disabled = (meta.current_page ?? 1) >= (meta.last_page ?? 1);
    }

    // Event Delegation on Wallets Grid
    document.getElementById('wallets-grid').addEventListener('click', (e) => {
        const card = e.target.closest('[data-wallet-card]');
        if (!card) return;
        const wId = Number(card.getAttribute('data-wallet-card'));

        if (e.target.closest('[data-pick-sender]')) {
            senderInput.value = String(wId);
            rotateKey();
            lookupWalletPreview(wId, senderPreview, true);
            document.getElementById('transfer-panel-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        if (e.target.closest('[data-pick-receiver]')) {
            receiverInput.value = String(wId);
            rotateKey();
            lookupWalletPreview(wId, receiverPreview, false);
            document.getElementById('transfer-panel-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        selectedWalletId = wId;
        document.querySelectorAll('[data-wallet-card]').forEach(c => {
            const match = Number(c.getAttribute('data-wallet-card')) === selectedWalletId;
            c.classList.toggle('border-emerald-500', match);
            c.classList.toggle('bg-emerald-50/30', match);
            c.classList.toggle('ring-2', match);
            c.classList.toggle('ring-emerald-500/15', match);
            c.classList.toggle('border-slate-200', !match);
        });
        loadTransactions(1);
    });

    // Period Tabs
    document.querySelectorAll('.period-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            activePeriod = btn.dataset.period;
            document.querySelectorAll('.period-btn').forEach(b => {
                const on = b === btn;
                b.classList.toggle('bg-white', on);
                b.classList.toggle('text-emerald-700', on);
                b.classList.toggle('shadow-2xs', on);
                b.classList.toggle('text-slate-600', !on);
            });
            loadAnalytics();
        });
    });

    document.getElementById('analytics-currency').addEventListener('change', loadAnalytics);

    // Wallet Explorer Search & Pagination
    let walletSearchTimer = null;
    document.getElementById('wallet-search-input').addEventListener('input', () => {
        clearTimeout(walletSearchTimer);
        walletSearchTimer = setTimeout(() => loadWalletsExplorer(1, false), 260);
    });
    document.getElementById('wallet-filter-currency').addEventListener('change', () => loadWalletsExplorer(1, false));
    document.getElementById('wallet-filter-status').addEventListener('change', () => loadWalletsExplorer(1, false));
    document.getElementById('btn-random-wallets').addEventListener('click', () => loadWalletsExplorer(1, true));
    document.getElementById('btn-wallets-prev').addEventListener('click', () => loadWalletsExplorer(Math.max(1, walletsPage - 1), false));
    document.getElementById('btn-wallets-next').addEventListener('click', () => loadWalletsExplorer(walletsPage + 1, false));

    // Wallet ID Input Lookups
    let senderLookupTimer = null;
    senderInput.addEventListener('input', () => {
        rotateKey();
        clearTimeout(senderLookupTimer);
        senderLookupTimer = setTimeout(() => lookupWalletPreview(senderInput.value, senderPreview, true), 220);
    });
    let receiverLookupTimer = null;
    receiverInput.addEventListener('input', () => {
        rotateKey();
        clearTimeout(receiverLookupTimer);
        receiverLookupTimer = setTimeout(() => lookupWalletPreview(receiverInput.value, receiverPreview, false), 220);
    });

    amountInput.addEventListener('input', updateFeePreview);
    amountInput.addEventListener('change', rotateKey);
    descInput.addEventListener('change', rotateKey);
    document.getElementById('btn-regenerate-key').addEventListener('click', rotateKey);
    document.getElementById('btn-open-transfer-modal').addEventListener('click', () => {
        document.getElementById('transfer-panel-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
        amountInput.focus();
    });

    // Ledger Filters & Pagination
    document.getElementById('filter-type').addEventListener('change', () => loadTransactions(1));
    document.getElementById('filter-direction').addEventListener('change', () => loadTransactions(1));
    let txSearchTimer = null;
    document.getElementById('filter-search').addEventListener('input', () => {
        clearTimeout(txSearchTimer);
        txSearchTimer = setTimeout(() => loadTransactions(1), 260);
    });
    document.getElementById('btn-reset-filters').addEventListener('click', () => {
        document.getElementById('filter-type').value = '';
        document.getElementById('filter-direction').value = '';
        document.getElementById('filter-search').value = '';
        loadTransactions(1);
    });
    document.getElementById('btn-prev-page').addEventListener('click', () => { if (txPage > 1) loadTransactions(txPage - 1); });
    document.getElementById('btn-next-page').addEventListener('click', () => loadTransactions(txPage + 1));

    // Transfer Form Submission
    document.getElementById('transfer-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        submitBtn.disabled = true;
        submitText.textContent = 'Processing Transfer...';
        feedbackEl.classList.add('hidden');

        const payload = {
            sender_wallet_id: Number(senderInput.value),
            receiver_wallet_id: Number(receiverInput.value),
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
                feedbackEl.className = 'mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800';
                feedbackEl.innerHTML = `<p class="font-bold">Rejected (${esc(result?.error?.code || String(response.status))})</p><p class="mt-1">${esc(errMsg)}</p>`;
                feedbackEl.classList.remove('hidden');
                showToast('error', 'Transfer Rejected', errMsg);
                return;
            }

            const summary = result.data.transfer;
            const newSenderBal = result.data.updated_sender_balance;
            feedbackEl.className = 'mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-900';
            feedbackEl.innerHTML = `
                <p class="font-bold text-emerald-800">Transfer Completed — ${esc(summary.reference)}</p>
                <div class="mt-1.5 space-y-0.5 text-[11px]">
                    <div>Amount Sent: <strong>${fmtMoney(summary.amount)} ${esc(summary.currency)}</strong></div>
                    <div>Server Fee: <strong>${fmtMoney(summary.applied_fee)} ${esc(summary.currency)}</strong></div>
                    <div>Total Deducted: <strong>${fmtMoney(summary.total_deducted)} ${esc(summary.currency)}</strong></div>
                    <div>New Sender Balance: <strong>${fmtMoney(newSenderBal)} ${esc(summary.currency)}</strong></div>
                </div>
            `;
            feedbackEl.classList.remove('hidden');
            showToast('success', `Transfer ${summary.reference}`, `Sent ${fmtMoney(summary.amount)} ${summary.currency} (Fee: ${fmtMoney(summary.applied_fee)}).`);

            amountInput.value = '';
            descInput.value = '';
            rotateKey();

            selectedWalletId = payload.sender_wallet_id;
            await Promise.all([
                loadAnalytics(),
                loadWalletsExplorer(walletsPage, false),
                lookupWalletPreview(senderInput.value, senderPreview, true),
                lookupWalletPreview(receiverInput.value, receiverPreview, false),
                loadTransactions(1),
            ]);
        } finally {
            submitBtn.disabled = false;
            submitText.textContent = 'Execute Instant Transfer';
        }
    });

    // Live Auto-Sync Poll (updates analytics smoothly when external stress tester runs!)
    setInterval(() => {
        if (document.getElementById('toggle-live-poll').checked && !document.hidden) {
            loadAnalytics();
        }
    }, 4000);

    // Boot initial UI state
    rotateKey();
    renderAnalytics(initialAnalytics);
    lookupWalletPreview(senderInput.value, senderPreview, true);
    lookupWalletPreview(receiverInput.value, receiverPreview, false);
    loadTransactions(1);
});
</script>
@endpush
