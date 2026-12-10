<?php

declare(strict_types=1);

namespace App\Services\Transfer;

use App\Contracts\FeeCalculatorInterface;
use App\DTOs\TransferData;
use App\DTOs\TransferResultData;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Enums\TransferStatus;
use App\Exceptions\CurrencyMismatchException;
use App\Exceptions\InactiveWalletException;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidTransferAmountException;
use App\Exceptions\SelfTransferException;
use App\Models\Transfer;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ExecuteTransferService
{
    public function __construct(
        private readonly FeeCalculatorInterface $feeCalculator,
    ) {}

    public function execute(TransferData $data): TransferResultData
    {
        if ($data->senderWalletId === $data->receiverWalletId) {
            throw new SelfTransferException;
        }

        $this->validateAmountLimits($data->normalizedAmount);

        return DB::transaction(function () use ($data): TransferResultData {
            // Acquire row-level FOR UPDATE locks in deterministic ascending ID order
            // to guarantee consistency under concurrency and prevent AB-BA deadlocks.
            $orderedIds = [$data->senderWalletId, $data->receiverWalletId];
            sort($orderedIds, SORT_NUMERIC);

            $lockedWallets = Wallet::query()
                ->whereIn('id', $orderedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Wallet|null $sender */
            $sender = $lockedWallets->get($data->senderWalletId);
            if ($sender === null) {
                throw (new ModelNotFoundException)->setModel(Wallet::class, [$data->senderWalletId]);
            }

            /** @var Wallet|null $receiver */
            $receiver = $lockedWallets->get($data->receiverWalletId);
            if ($receiver === null) {
                throw (new ModelNotFoundException)->setModel(Wallet::class, [$data->receiverWalletId]);
            }

            $this->assertWalletsEligible($sender, $receiver);

            $feeCalculation = $this->feeCalculator->calculate($data->normalizedAmount, $sender->currency);
            $senderBefore = bcadd((string) $sender->balance, '0', 2);

            if (bccomp($senderBefore, $feeCalculation->totalDeducted, 2) < 0) {
                throw new InsufficientBalanceException(
                    available: $senderBefore,
                    required: $feeCalculation->totalDeducted,
                    amount: $feeCalculation->amount,
                    fee: $feeCalculation->feeAmount,
                    currency: $sender->currency,
                );
            }

            $senderAfterPrincipal = bcsub($senderBefore, $feeCalculation->amount, 2);
            $senderAfterFee = bcsub($senderAfterPrincipal, $feeCalculation->feeAmount, 2);
            $receiverBefore = bcadd((string) $receiver->balance, '0', 2);
            $receiverAfter = bcadd($receiverBefore, $feeCalculation->amount, 2);

            $sender->update(['balance' => $senderAfterFee]);
            $receiver->update(['balance' => $receiverAfter]);

            $timestamp = now();

            $transfer = Transfer::query()->create([
                'reference' => $this->generateReference('TRF'),
                'sender_wallet_id' => $sender->id,
                'receiver_wallet_id' => $receiver->id,
                'currency' => $sender->currency,
                'amount' => $feeCalculation->amount,
                'fee_amount' => $feeCalculation->feeAmount,
                'total_deducted' => $feeCalculation->totalDeducted,
                'fee_rule_snapshot' => $feeCalculation->toRuleSnapshot(),
                'status' => TransferStatus::Completed,
                'idempotency_key' => $data->idempotencyKey,
                'description' => $data->description,
            ]);

            // 1. Sender Principal Debit Ledger Entry
            WalletTransaction::query()->create([
                'reference' => $this->generateReference('TXN'),
                'wallet_id' => $sender->id,
                'transfer_id' => $transfer->id,
                'counterparty_wallet_id' => $receiver->id,
                'type' => TransactionType::TransferOut,
                'direction' => TransactionDirection::Debit,
                'currency' => $sender->currency,
                'amount' => $feeCalculation->amount,
                'balance_before' => $senderBefore,
                'balance_after' => $senderAfterPrincipal,
                'description' => $data->description ?? sprintf('P2P transfer to %s', $receiver->wallet_number),
                'metadata' => ['transfer_reference' => $transfer->reference],
                'created_at' => $timestamp,
            ]);

            // 2. Sender Transfer Fee Debit Ledger Entry
            if (bccomp($feeCalculation->feeAmount, '0.00', 2) > 0) {
                WalletTransaction::query()->create([
                    'reference' => $this->generateReference('TXN'),
                    'wallet_id' => $sender->id,
                    'transfer_id' => $transfer->id,
                    'counterparty_wallet_id' => $receiver->id,
                    'type' => TransactionType::TransferFee,
                    'direction' => TransactionDirection::Debit,
                    'currency' => $sender->currency,
                    'amount' => $feeCalculation->feeAmount,
                    'balance_before' => $senderAfterPrincipal,
                    'balance_after' => $senderAfterFee,
                    'description' => sprintf('Transfer fee (%s%%) for %s', $feeCalculation->ratePercent, $transfer->reference),
                    'metadata' => $feeCalculation->toRuleSnapshot(),
                    'created_at' => $timestamp,
                ]);
            }

            // 3. Receiver Principal Credit Ledger Entry
            WalletTransaction::query()->create([
                'reference' => $this->generateReference('TXN'),
                'wallet_id' => $receiver->id,
                'transfer_id' => $transfer->id,
                'counterparty_wallet_id' => $sender->id,
                'type' => TransactionType::TransferIn,
                'direction' => TransactionDirection::Credit,
                'currency' => $receiver->currency,
                'amount' => $feeCalculation->amount,
                'balance_before' => $receiverBefore,
                'balance_after' => $receiverAfter,
                'description' => $data->description ?? sprintf('P2P transfer from %s', $sender->wallet_number),
                'metadata' => ['transfer_reference' => $transfer->reference],
                'created_at' => $timestamp,
            ]);

            $transfer->load(['senderWallet.user', 'receiverWallet.user']);

            return new TransferResultData(
                transfer: $transfer,
                feeCalculation: $feeCalculation,
                updatedSenderBalance: $senderAfterFee,
                updatedReceiverBalance: $receiverAfter,
                idempotentReplay: false,
            );
        }, attempts: 3);
    }

    private function validateAmountLimits(string $normalizedAmount): void
    {
        $minAmount = bcadd((string) config('wallet.limits.min_transfer_amount', '1.00'), '0', 2);
        $maxAmount = bcadd((string) config('wallet.limits.max_transfer_amount', '100000.00'), '0', 2);

        if (bccomp($normalizedAmount, $minAmount, 2) < 0) {
            throw new InvalidTransferAmountException(
                message: sprintf('Transfer amount must be at least %s.', $minAmount),
                context: ['min_amount' => $minAmount, 'provided_amount' => $normalizedAmount],
            );
        }

        if (bccomp($normalizedAmount, $maxAmount, 2) > 0) {
            throw new InvalidTransferAmountException(
                message: sprintf('Transfer amount cannot exceed %s.', $maxAmount),
                context: ['max_amount' => $maxAmount, 'provided_amount' => $normalizedAmount],
            );
        }
    }

    private function assertWalletsEligible(Wallet $sender, Wallet $receiver): void
    {
        if (! $sender->isActive()) {
            throw new InactiveWalletException($sender->id, 'sender', $sender->status->value);
        }

        if (! $receiver->isActive()) {
            throw new InactiveWalletException($receiver->id, 'receiver', $receiver->status->value);
        }

        if ($sender->currency !== $receiver->currency) {
            throw new CurrencyMismatchException($sender->currency, $receiver->currency);
        }
    }

    private function generateReference(string $prefix): string
    {
        return sprintf('%s-%s-%s', $prefix, now()->format('Ymd'), strtoupper(Str::random(10)));
    }
}
