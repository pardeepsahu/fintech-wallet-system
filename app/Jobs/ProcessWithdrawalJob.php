<?php

namespace App\Jobs;

use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Enums\WalletLedgerType;
use App\Enums\WithdrawalStatus;
use App\Services\WalletLedgerService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessWithdrawalJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $withdrawalId) {}

    public function handle(WalletLedgerService $walletLedgerService): void 
    {
        Log::info('Withdrawal job started', ['withdrawal_id' => $this->withdrawalId]);

        try {
            DB::transaction(function () use ($walletLedgerService) {

                $withdrawal = Withdrawal::whereKey($this->withdrawalId)->lockForUpdate()->first();

                if (!$withdrawal) {
                    return;
                }

                if ($withdrawal->status !== WithdrawalStatus::PROCESSING->value) {
                    return;
                }

                $wallet = Wallet::where('user_id', $withdrawal->user_id)->lockForUpdate()->firstOrFail();

                /*
                * Simulated success
                */

                $wallet->decrement('locked_balance', $withdrawal->amount);

                $withdrawal->update(['status' => WithdrawalStatus::PROCESSED->value, 'processed_at' => now()]);

                $walletLedgerService->createDebitEntry(
                    wallet: $wallet,
                    user: $withdrawal->user,
                    amount: $withdrawal->amount,
                    openingBalance: $wallet->available_balance,
                    closingBalance: $wallet->available_balance,
                    type: WalletLedgerType::WITHDRAWAL_PROCESSED,
                    referenceType: 'withdrawal',
                    referenceId: $withdrawal->id
                );

                Log::info('Withdrawal processed', ['withdrawal_id' => $withdrawal->id, 'amount' => $withdrawal->amount]);

            }, 3);
        } catch (\Throwable $e) {

            Withdrawal::whereKey($this->withdrawalId)->increment('retry_count');

            Log::error('Withdrawal processing failed', ['withdrawal_id' => $this->withdrawalId, 'error' => $exception->getMessage()]);

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        DB::transaction(function () {

            $withdrawal = Withdrawal::whereKey($this->withdrawalId)->lockForUpdate()->first();

            if (!$withdrawal) {
                return;
            }

            if ($withdrawal->status === WithdrawalStatus::PROCESSED->value) {
                return;
            }

            if ($withdrawal->status === WithdrawalStatus::FAILED->value) {
                return;
            }

            $wallet = Wallet::where('user_id', $withdrawal->user_id)->lockForUpdate()->first();

            $wallet->increment('available_balance', $withdrawal->amount);

            $wallet->decrement('locked_balance', $withdrawal->amount);

            $withdrawal->update(['status' => WithdrawalStatus::FAILED->value, 'retry_count' => 3]);

            Log::error('Withdrawal processing failed', ['withdrawal_id' => $this->withdrawalId, 'error' => $exception->getMessage()]);
        });
    }
}