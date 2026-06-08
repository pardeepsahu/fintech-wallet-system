<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\WalletLedgerService;
use Illuminate\Support\Str;
use App\Enums\WalletLedgerType;
use App\Enums\WithdrawalStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Jobs\ProcessWithdrawalJob;
use App\Services\IdempotencyService;
use Illuminate\Support\Facades\Cache;

class WithdrawalService
{
    public function __construct(
        private WalletLedgerService $walletLedgerService,
        private readonly IdempotencyService $idempotencyService
    ) {}

    public function list($request): LengthAwarePaginator
    {
        return Withdrawal::query()
            ->with('user')
            ->when(
                $request->status,
                fn ($q) => $q->where('status', $request->status)
            )
            ->latest()
            ->paginate($request->integer('per_page', 15));
    }

    public function request(User $user, float $amount, string $idempotencyKey): Withdrawal
    {
        $requestHash = hash('sha256', json_encode(['user_id' => $user->id, 'amount' => $amount]));

        return DB::transaction(function () use ($user, $amount) {

        $existing = $this->idempotencyService->find($user->id, $idempotencyKey);

            if ($existing) {

                if ($existing->request_hash !== $requestHash) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => [
                            'This idempotency key was already used with a different request.'
                        ]
                    ]);
                }

                if (!empty($existing->response_data['withdrawal_id'])) {
                    return Wallet::findOrFail($existing->response_data['withdrawal_id']);
                }
            }

            try {
                $idempotencyRecord = $this->idempotencyService->create(userId: $user->id, key: $idempotencyKey, hash: $requestHash);
            } catch (\QueryException $e) {
                $existing = $this->idempotencyService->find($user->id, $idempotencyKey);
                if ($existing && !empty($existing->response_data['withdrawal_id'])) {
                    return Wallet::findOrFail($existing->response_data['withdrawal_id']);
                }

                throw ValidationException::withMessages([
                    'idempotency_key' => [
                        'Request is already being processed.'
                    ]
                ]);
            }

            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            if ($wallet->available_balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => [
                        'Insufficient wallet balance.'
                    ]
                ]);
            }

            $wallet->decrement('available_balance', $amount);

            $wallet->increment('locked_balance', $amount);

            $wallet->refresh();

            $withdrawal = Withdrawal::create([
                'withdrawal_number' => Str::uuid(),
                'user_id' => $user->id,
                'amount' => $amount,
                'status' => 'PENDING'
            ]);

            $this->walletLedgerService->createDebitEntry(
                wallet: $wallet,
                user: $user,
                amount: $amount,
                openingBalance: $wallet->available_balance + $amount,
                closingBalance: $wallet->available_balance,
                type: WalletLedgerType::WITHDRAWAL_REQUEST,
                referenceType: 'withdrawal',
                referenceId: $withdrawal->id
            );

            $this->idempotencyService->updateResponse($idempotencyRecord, ['withdrawal_id' => $withdrawal->id]);

            Cache::forget('admin_dashboard');

            return $withdrawal;

        }, 3);
    }

    public function approve(Withdrawal $withdrawal): Withdrawal
    {
        return DB::transaction(function () use ($withdrawal) {

            $withdrawal = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($withdrawal->status !== WithdrawalStatus::PENDING->value) {
                throw ValidationException::withMessages([
                    'withdrawal' => ['Already processed']
                ]);
            }

            $withdrawal->update([
                'status' => WithdrawalStatus::PROCESSING->value
            ]);

            ProcessWithdrawalJob::dispatch($withdrawal->id);

            Cache::forget('admin_dashboard');

            return $withdrawal;
        });
    }

    public function reject(Withdrawal $withdrawal): Withdrawal
    {
        return DB::transaction(function () use ($withdrawal) {

            $withdrawal = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($withdrawal->status !== WithdrawalStatus::PENDING->value) {
                throw ValidationException::withMessages([
                    'withdrawal' => ['Cannot reject']
                ]);
            }

            $wallet = Wallet::where('user_id', $withdrawal->user_id)->lockForUpdate()->firstOrFail();

            $wallet->increment('available_balance', $withdrawal->amount);

            $wallet->decrement('locked_balance', $withdrawal->amount);

            $wallet->refresh();

            $withdrawal->update([
                'status' => WithdrawalStatus::REJECTED->value
            ]);

            $this->walletLedgerService->createCreditEntry(
                wallet: $wallet,
                user: $withdrawal->user,
                amount: $withdrawal->amount,
                openingBalance: $wallet->available_balance - $withdrawal->amount,
                closingBalance: $wallet->available_balance,
                type: WalletLedgerType::WITHDRAWAL_REVERSED,
                referenceType: 'withdrawal',
                referenceId: $withdrawal->id
            );

            Cache::forget('admin_dashboard');
            
            return $withdrawal;
        });
    }
}