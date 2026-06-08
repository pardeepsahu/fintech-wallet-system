<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Enums\WalletLedgerType;
use App\Services\IdempotencyService;
use Illuminate\Support\Facades\Cache;

class WalletService
{
    public function __construct(
        private readonly WalletLedgerService $walletLedgerService,
        private readonly IdempotencyService $idempotencyService
    ) {}

    public function topup(User $user, float $amount, string $idempotencyKey): Wallet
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

                if (!empty($existing->response_data['wallet_id'])) {
                    return Wallet::findOrFail($existing->response_data['wallet_id']);
                }
            }

            try {
                $idempotencyRecord = $this->idempotencyService->create(userId: $user->id, key: $idempotencyKey, hash: $requestHash);
            } catch (\QueryException $e) {
                $existing = $this->idempotencyService->find($user->id, $idempotencyKey);
                if ($existing && !empty($existing->response_data['wallet_id'])) {
                    return Wallet::findOrFail($existing->response_data['wallet_id']);
                }

                throw ValidationException::withMessages([
                    'idempotency_key' => [
                        'Request is already being processed.'
                    ]
                ]);
            }

            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            $openingBalance = $wallet->available_balance;

            $wallet->increment('available_balance', $amount);

            $wallet->refresh();

            Cache::forget('admin_dashboard');

            $this->walletLedgerService->createCreditEntry(
                wallet: $wallet,
                user: $user,
                amount: $amount,
                openingBalance: $openingBalance,
                closingBalance: $wallet->available_balance,
                type: WalletLedgerType::WALLET_TOPUP,
                referenceType: 'wallet',
                referenceId: $wallet->id
            );

            $this->idempotencyService->updateResponse($idempotencyRecord, ['wallet_id' => $wallet->id]);

            return $wallet;
        }, 3);
    }

    public function debit(Wallet $wallet, User $user, float $amount, string $referenceType, int $referenceId): void 
    {
        if ($wallet->available_balance < $amount) {
            throw ValidationException::withMessages([
                'amount' => ['Insufficient wallet balance.']
            ]);
        }

        $openingBalance = $wallet->available_balance;

        $wallet->decrement('available_balance', $amount);

        $wallet->refresh();

        $this->walletLedgerService->createDebitEntry(
            wallet: $wallet,
            user: $user,
            amount: $amount,
            openingBalance: $openingBalance,
            closingBalance: $wallet->available_balance,
            type: WalletLedgerType::ORDER_PAYMENT,
            referenceType: $referenceType,
            referenceId: $referenceId
        );
    }
}