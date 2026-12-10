# Wallet & Instant P2P Transfer System
 
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-InnoDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![Tests](https://img.shields.io/badge/PHPUnit-24%20Passed%20(152%20Assertions)-10B981?style=flat-square)

A production-grade **Laravel 12** application for managing multi-user digital wallets and executing instant peer-to-peer (P2P) balance transfers with **strict server-side fee calculation**, **immutable financial auditability**, **deadlock-free pessimistic concurrency control**, **idempotency duplicate-request protection**, and **multi-period transfer analytics scaled for 1,000,000+ accounts**.

---

## Screenshots

### Ledger Observatory — Platform Overview
The redesigned command-console view surfaces the 1M-account scale, platform liquidity, transfer activity, fee revenue, and live operational events in one system-specific observatory screen:

![RQMMYAT Ledger Observatory Platform Overview](docs/screenshots/wallet-dashboard.png)

### Companion External Load Tester — 1,000 Randomized Transfers Across 1M Accounts
A separate external black-box HTTP stress-testing system built specifically to hammer the primary Laravel Transfer API with high-volume, dynamically randomized transfers of mixed types in a short window (`1,000/1,000` transfers completed in `01:14` with **0 errors/deadlocks** and **0 negative balances**):

![External Load Tester 1000-Transfer Benchmark](docs/screenshots/external-load-tester-1000.jpg)

### Live Per-Request JSON & Concurrency Inspector
Real-time multi-worker HTTP stream showing `201 Created`, `200 Idempotent Replay`, `422` business-rule rejections, live wallet deltas, and raw Request/Response JSON inspection:

![Concurrent Load & Live API Response Inspector](docs/screenshots/concurrency-inspector.png)

---

## Key Engineering Highlights

- **Clean Layered Architecture (Zero Business Logic in Controllers):**
  - **Form Requests** (`ExecuteTransferRequest`, `ListWalletTransactionsRequest`) handle input validation and construct immutable **PHP 8.2 `readonly` DTOs**.
  - **Strategy / Contract Pattern** (`FeeCalculatorInterface` & `ConfigurableFeeCalculator`) computes transfer fees exclusively on the server using arbitrary-precision `bcmath`.
  - **Domain Services** (`ExecuteTransferService`, `IdempotencyService`, `WalletQueryService`, `TransferAnalyticsService`) encapsulate ACID transaction boundaries, row locking, analytics, and ledger persistence.
  - **Backed Enums** (`WalletStatus`, `TransferStatus`, `TransactionType`, `TransactionDirection`, `IdempotencyStatus`) and **Domain Exceptions** ensure type safety and standardized JSON error responses (`404`, `409`, `422`).
  - **Eloquent API Resources** (`WalletResource`, `TransferSummaryResource`, `WalletTransactionResource`) enforce clean API contracts.
- **Financial Accuracy & Immutable Audit Trail:**
  - All monetary columns use MySQL `DECIMAL(18, 2)` paired with PHP `bcmath` (`bcadd`, `bcsub`, `bcmul`, `bcdiv`, `bccomp`) — eliminating IEEE-754 floating-point drift.
  - Database-level `CHECK` constraints enforce non-negative wallet balances (`balance >= 0`), positive transfer amounts, and distinct sender/receiver wallets.
  - Every balance movement writes immutable entries to `wallet_transactions` recording exact `balance_before` and `balance_after`. An Eloquent model guard throws a `LogicException` if any code attempts to update or delete an existing ledger entry.
- **Concurrency & Deadlock Prevention:**
  - Inside `DB::transaction`, `ExecuteTransferService` sorts the two wallet IDs in ascending numerical order (`min(sender, receiver)` then `max(sender, receiver)`) before executing `SELECT ... FOR UPDATE`.
  - This guarantees serial consistency when concurrent requests target the same wallet **and** eliminates `AB-BA` deadlocks when Wallet A and Wallet B transfer to each other simultaneously.
- **Duplicate Request Protection (Idempotency):**
  - `POST /api/transfers` enforces an `Idempotency-Key` header backed by the `idempotency_keys` table and a unique key on `transfers.idempotency_key`.
  - Retrying the same request due to network timeouts replays the cached response (`X-Idempotent-Replayed: true`) without charging the sender twice.
  - Reusing an `Idempotency-Key` with altered parameters is detected via SHA-256 canonical payload hashing and rejected (`422 IDEMPOTENCY_KEY_PAYLOAD_MISMATCH`), while concurrent in-flight duplicates receive `409 IDEMPOTENCY_REQUEST_IN_PROGRESS`.
- **1M-Scale Analytics & Interactive Blade Dashboard:**
  - Light-mode single-page console at `GET /` featuring platform liquidity KPIs, **Hourly / Daily / Weekly / Monthly transfer volume & fee revenue analytics**, a searchable/paginated account explorer, a zero-reload `fetch()` transfer form, and a filterable/paginated transaction audit trail.

---

## Project Architecture

RQMMYAT is organized as a domain-first Laravel application. The HTTP layer is intentionally thin: it validates input, delegates to application services, and serializes stable API resources. Financial rules, locking, idempotency, and ledger writes remain inside explicit services and database transactions.

### System shape

```mermaid
flowchart LR
    Client[Web Dashboard / Postman / External Stress Tester]
    Api[HTTP API + Blade Entry Points]
    Validation[Form Requests + Readonly DTOs]
    Domain[Application Services]
    Fee[Server Fee Strategy]
    Idem[Idempotency Service]
    Query[Wallet & Analytics Query Services]
    DB[(MySQL InnoDB)]
    Ledger[Immutable Wallet Ledger]
    Events[API Resources + Live Dashboard State]

    Client --> Api
    Api --> Validation
    Validation --> Domain
    Domain --> Fee
    Domain --> Idem
    Domain --> DB
    Query --> DB
    DB --> Ledger
    Domain --> Events
    Query --> Events

    classDef edge fill:#111315,color:#F3F2EE,stroke:#272B30
    classDef service fill:#D8F3E5,color:#003825,stroke:#006C4A
    classDef data fill:#ECEAE4,color:#141619,stroke:#8C8980
    class Client,Api edge
    class Validation,Domain,Fee,Idem,Query service
    class DB,Ledger,Events data
```

### Transfer execution path

The core transfer is deliberately treated as a financial command with a single atomic boundary:

```mermaid
sequenceDiagram
    participant C as Client
    participant R as ExecuteTransferRequest
    participant S as ExecuteTransferService
    participant I as IdempotencyService
    participant F as FeeCalculator
    participant W as Wallet Rows
    participant L as Wallet Ledger

    C->>R: POST /api/transfers + Idempotency-Key
    R->>R: Validate payload and create TransferData
    R->>S: Execute command
    S->>I: Reserve / verify request fingerprint
    I-->>S: New request or cached replay
    S->>W: Begin transaction + lock wallets in ascending ID order
    S->>F: Calculate fee with bcmath
    F-->>S: Applied fee + total debit
    S->>W: Verify status, currency, balance, and distinct wallets
    S->>W: Debit sender and credit receiver
    S->>L: Write immutable transfer_out, transfer_fee, transfer_in rows
    S-->>I: Commit response for safe replay
    S-->>C: 201 Created / 200 Replay / 409 Conflict / 422 Rule Error
```

### Responsibility map

| Boundary | Owns | Does not own |
|---|---|---|
| HTTP controllers | Routing, authorization boundary, response status | Fee math, balance mutation, locking |
| Form Requests | Validation and DTO construction | Database writes |
| `ExecuteTransferService` | Atomic transfer orchestration and invariants | Presentation formatting |
| `ConfigurableFeeCalculator` | Server-side percentage, floor, cap, and bcmath rounding | Wallet persistence |
| `IdempotencyService` | Request fingerprinting, reservation, replay, and conflict state | Transfer business rules |
| Eloquent models | Persistence mapping and immutable ledger guard | Cross-aggregate orchestration |
| Query services | Indexed pagination, sampling, and analytics aggregation | Mutating balances |
| API resources | Stable JSON contract and field visibility | Domain decisions |

### Financial invariants

Every completed transfer must preserve these invariants inside one MySQL transaction:

- Sender and receiver wallets are different, active, and currency-compatible.
- `sender balance >= amount + applied fee` before any debit is persisted.
- Wallet rows are locked in deterministic ascending ID order to prevent double-spend races and `AB-BA` deadlocks.
- One transfer produces three immutable ledger movements: principal out, fee debit, and principal in.
- Reusing an idempotency key with the same payload replays the original result; changing the payload is rejected.
- No wallet balance can become negative, including under concurrent requests.

### Repository map

```text
app/
├── Contracts/FeeCalculatorInterface.php
├── Console/Commands/SeedMillionAccountsCommand.php
├── DTOs/
│   ├── FeeCalculationData.php
│   ├── TransactionFilterData.php
│   ├── TransferData.php
│   └── TransferResultData.php
├── Enums/
│   ├── IdempotencyStatus.php
│   ├── TransactionDirection.php
│   ├── TransactionType.php
│   ├── TransferStatus.php
│   └── WalletStatus.php
├── Exceptions/
│   ├── CurrencyMismatchException.php
│   ├── DomainException.php
│   ├── IdempotencyConflictException.php
│   ├── InactiveWalletException.php
│   ├── InsufficientBalanceException.php
│   ├── InvalidTransferAmountException.php
│   └── SelfTransferException.php
├── Http/
│   ├── Controllers/
│   │   ├── Api/{TransferAnalyticsController,TransferController,WalletController,WalletTransactionController}.php
│   │   └── Web/DashboardController.php
│   ├── Requests/{ExecuteTransferRequest,ListWalletTransactionsRequest}.php
│   └── Resources/{TransferSummaryResource,WalletResource,WalletTransactionResource}.php
├── Models/{IdempotencyKey,Transfer,User,Wallet,WalletTransaction}.php
└── Services/
    ├── Fee/ConfigurableFeeCalculator.php
    ├── Idempotency/IdempotencyService.php
    └── Transfer/{ExecuteTransferService,TransferAnalyticsService}.php
    └── Wallet/WalletQueryService.php
```

The companion [`wallet-stress-tester`](../wallet-stress-tester) is intentionally kept outside the Laravel application boundary. It behaves like an external client, exercises the public HTTP contract, and performs an independent black-box audit of throughput, server errors, and negative balances.

---

## Requirements

- **PHP:** `8.2+` with `bcmath`, `pdo_mysql`, `mbstring`, `openssl` extensions
- **Composer:** `2.x`
- **Database:** **MySQL 8.0+** or **MariaDB 10.4+** (InnoDB engine)
- **Node.js & NPM:** `18+` (pre-configured for Vite + Tailwind CSS v4 builds with CDN fallback)

---

## Setup Instructions

### 1. Clone the Repository & Install PHP Dependencies

```bash
git clone https://github.com/3isa2002/rqmmyat-wallet-system.git
cd rqmmyat-wallet-system
composer install
```

### 2. Configure Environment & MySQL Database

```bash
cp .env.example .env
php artisan key:generate
```

Create two MySQL databases (`rqmmyat_wallet` for the application, and `rqmmyat_wallet_test` for running automated tests):

```sql
CREATE DATABASE rqmmyat_wallet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE rqmmyat_wallet_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Update `.env` with your MySQL credentials:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rqmmyat_wallet
DB_USERNAME=root
DB_PASSWORD=

# Configurable Server-Side Fee Policy
WALLET_DEFAULT_CURRENCY=EGP
WALLET_FEE_PERCENTAGE=1.50
WALLET_FEE_MIN=2.00
WALLET_FEE_MAX=50.00
WALLET_MIN_TRANSFER_AMOUNT=1.00
WALLET_MAX_TRANSFER_AMOUNT=100000.00
WALLET_IDEMPOTENCY_TTL_HOURS=24
```

### 3. Run Migrations & Seed Sample Data

```bash
php artisan migrate --seed
```

*(Optional — 1,000,000-Account Scale Benchmark)*: To provision **1,000,000 users and 1,000,000 wallets** plus multi-period transfer history across hour/day/week/month windows:

```bash
php artisan wallet:seed-million --count=1000000 --chunk=50000
```

### 4. Build Frontend Assets & Start Server

```bash
npm install
npm run build
php artisan serve
```

Visit **`http://127.0.0.1:8000`** in your browser to use the interactive Wallet Dashboard.

---

## Seeded Sample Wallets

Running `php artisan migrate:fresh --seed` provisions 5 realistic wallets and executes 3 sample P2P transfers through `ExecuteTransferService`:

| ID | Wallet Number | Owner | Currency | Status | Opening Deposit | Post-Seed Balance | Purpose |
|---|---|---|---|---|---|---|---|
| `1` | `WLT-EGP-1001` | Ahmed Hassan | `EGP` | `active` | `5,000.00` | `4,517.00` | Active sender/receiver |
| `2` | `WLT-EGP-1002` | Sara Mahmoud | `EGP` | `active` | `2,500.00` | `2,717.30` | Active sender/receiver |
| `3` | `WLT-EGP-1003` | Mohamed Eissa | `EGP` | `active` | `450.00` | `705.00` | Active low-balance wallet |
| `4` | `WLT-USD-2001` | Nour Ibrahim | `USD` | `active` | `1,200.00` | `1,200.00` | Cross-currency edge-case testing |
| `5` | `WLT-EGP-9001` | Omar Khaled | `EGP` | `frozen` | `850.00` | `850.00` | Frozen wallet edge-case testing |

---

## Server-Side Fee Formula

Configured in `config/wallet.php`:
- **Base Formula:** `raw_fee = round_half_up(amount * 1.50%, 2)` using `bcmath`
- **Minimum Fee Floor:** `2.00`
- **Maximum Fee Cap:** `50.00`
- **Total Sender Deduction:** `amount + applied_fee` (receiver is credited the exact `amount`).
- **Ledger Movements per Transfer:**
  1. `transfer_out` (`debit` on sender for `amount`)
  2. `transfer_fee` (`debit` on sender for `applied_fee`)
  3. `transfer_in` (`credit` on receiver for `amount`)

---

## REST API Documentation

### 1. Retrieve Wallet Details & Recent Transactions
`GET /api/wallets/{id}`

```bash
curl -X GET "http://127.0.0.1:8000/api/wallets/1" -H "Accept: application/json"
```

### 2. Execute Instant P2P Transfer
`POST /api/transfers`

- **Required Header:** `Idempotency-Key: <unique-key-per-transfer-intent>`

```bash
curl -X POST "http://127.0.0.1:8000/api/transfers" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d" \
  -d '{
    "sender_wallet_id": 1,
    "receiver_wallet_id": 2,
    "amount": "250.00",
    "description": "Invoice settlement #104"
  }'
```

**Sample `201 Created` Response:**
```json
{
  "success": true,
  "message": "Transfer executed successfully.",
  "idempotent_replay": false,
  "data": {
    "transfer": {
      "id": 4,
      "reference": "TRF-20261209-9K4P2X7M1Q",
      "status": "completed",
      "currency": "EGP",
      "amount": "250.00",
      "applied_fee": "3.75",
      "total_deducted": "253.75",
      "fee_details": {
        "rate_percent": "1.50",
        "min_fee": "2.00",
        "max_fee": "50.00",
        "currency": "EGP"
      },
      "description": "Invoice settlement #104",
      "sender_wallet": {
        "id": 1,
        "wallet_number": "WLT-EGP-1001",
        "owner_name": "Ahmed Hassan"
      },
      "receiver_wallet": {
        "id": 2,
        "wallet_number": "WLT-EGP-1002",
        "owner_name": "Sara Mahmoud"
      },
      "created_at": "2026-12-09T20:35:00+02:00"
    },
    "applied_fee": "3.75",
    "total_deducted": "253.75",
    "updated_sender_balance": "4263.25"
  }
}
```

### 3. Retrieve Paginated & Filtered Wallet Transactions
`GET /api/wallets/{id}/transactions`

Supported query parameters:
- `page` (integer, default `1`)
- `per_page` (integer `1..100`, default `15`)
- `type` (`deposit`, `transfer_out`, `transfer_in`, `transfer_fee`)
- `direction` (`credit`, `debit`)
- `date_from` / `date_to` (`YYYY-MM-DD`)
- `min_amount` / `max_amount` (decimal)
- `search` (matches transaction `reference` or `description`)

```bash
curl -X GET "http://127.0.0.1:8000/api/wallets/1/transactions?direction=debit&type=transfer_out&per_page=10" \
  -H "Accept: application/json"
```

### 4. Paginated & Searchable Wallets + 1M-Scale Random Sampler
`GET /api/wallets`

Supports pagination and indexed filtering (`page`, `per_page`, `search`, `currency`, `status`), as well as O(1) primary-key random sampling (`?sample=random&limit=60`).

```bash
curl -X GET "http://127.0.0.1:8000/api/wallets?per_page=12&currency=EGP&status=active" -H "Accept: application/json"
```

### 5. Transfer Activity & Fee Revenue Analytics
`GET /api/transfers/analytics`

Returns transfer counts, principal volume moved, server fees collected, gross deductions, and time-bucket series for `period` in `hour | day | week | month` and `currency` in `EGP | USD`.

```bash
curl -X GET "http://127.0.0.1:8000/api/transfers/analytics?period=day&currency=EGP" -H "Accept: application/json"
```

---

## Postman Collection

Import [`postman/RQMMYAT_Wallet_Transfer_API.postman_collection.json`](postman/RQMMYAT_Wallet_Transfer_API.postman_collection.json) directly into Postman. It comes pre-configured with `{{base_url}}`, automatic `{{$guid}}` `Idempotency-Key` generation, an idempotent retry demonstration request, analytics/sampling requests, and validation edge-case requests.

---

## Running Automated Tests

Configure `rqmmyat_wallet_test` in `phpunit.xml` (pre-configured out of the box) and run:

```bash
php artisan test
```

The test suite (**24 tests, 152 assertions**) runs directly against **MySQL InnoDB** and covers:
- `FeeCalculatorTest` — Percentage calculation, min/max fee clamping, and `bcmath` half-up rounding precision.
- `WalletDetailsApiTest` & `WalletTransactionsApiTest` — Contract structure, pagination, and multi-parameter filtering.
- `TransferAnalyticsApiTest` — Hourly, daily, weekly, and monthly transfer volume/fee analytics plus paginated and random-sampled wallet queries.
- `TransferExecutionApiTest` — Server-side fee enforcement, balance mutations, 3-entry audit trail accuracy, and ledger immutability.
- `TransferEdgeCasesTest` — Self-transfers, insufficient balance when `amount` fits but `amount + fee` exceeds balance, frozen wallets, currency mismatches, and invalid input scales.
- `TransferIdempotencyTest` — Safe duplicate retry replay, payload mutation rejection, and `409` in-flight lock protection.
- `TransferConcurrencyTest` — **True multi-process OS concurrency tests** spawning simultaneous PHP workers contending on the same MySQL wallet row (`FOR UPDATE`) to prove zero double-spending and zero `AB-BA` deadlocks.
- `DashboardFeatureTest` — Blade dashboard rendering verification.

---

## Companion External Stress-Testing System (High-Volume Randomized Load Verifier)

To validate the primary Wallet & Transfer System beyond unit tests and static scripts, I built a **separate standalone External Load Tester & Live API Response Inspector** (a decoupled Node.js SSE service) that acts as an independent external client communicating directly with this Laravel API over HTTP (`GET /api/wallets`, `POST /api/transfers`).

### How It Stress-Tests the Transfer System
- **Dynamic & Non-Fixed Workload on Every Run:** Instead of replaying fixed, hardcoded scenarios, every test run generates a fresh cryptographic random seed, samples random accounts across the **1,000,000-account** database, randomizes transfer amounts across tiers, and varies probability weights dynamically.
- **High-Throughput Burst Across Mixed Transfer Types:** Launches **8 concurrent HTTP workers** firing **1,000+ rapid transfers** in under ~1.5 minutes across all real-world and adversarial cases simultaneously:
  - **Valid Varied Transfers (`201 Created`):** Randomized micro, standard, and high-value P2P transfers across active `EGP` and `USD` accounts.
  - **Idempotent Network Retries (`200 Replayed`):** Re-sends earlier transfers with identical `Idempotency-Key` headers to confirm cached replay without double-charging.
  - **Concurrent Key Collisions (`409 Key Lock`):** Multiple workers firing the same `Idempotency-Key` at the exact same millisecond.
  - **Adversarial & Edge-Case Guards (`422 Rejected`):** Overdraft bursts, tampered `Idempotency-Key` payloads, frozen accounts, cross-currency (`EGP <-> USD`) transfers, self-transfers, and malformed decimal precision.
- **Live Streaming & Black-Box Audit:** Streams every HTTP request and exact Laravel JSON response in real time and verifies zero `5xx` errors, zero MySQL deadlocks, and zero negative balances.

### Verified 1,000-Transfer Benchmark Results (Seed `#FE80F735`)

| Metric | Observed Result |
|---|---|
| **Total Randomized Transfers** | `1,000 / 1,000` (across 180 randomly sampled accounts from 1M pool) |
| **Total Elapsed Time** | **`01:14` (`74,195 ms`)** — within 5-minute SLA |
| **Throughput & Latency** | `13.48 req/s` &bull; Avg `591.34 ms` / P95 `905.03 ms` |
| **Successful Transfers (`201`)** | `694` (`203,509.73` principal moved &bull; `3,543.76` server fees collected) |
| **Idempotent Replays (`200`)** | `75` (duplicate charges prevented) |
| **Business Rule Rejections (`422`)** | `230` |
| **Concurrent Key Locks (`409`)** | `1` |
| **5xx Errors / Deadlocks / Negative Wallets** | **`0` / `0` / `0` (100% PASSED)** |
