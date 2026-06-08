<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedger;
use Illuminate\Support\Str;
use App\Enums\WalletLedgerType;

class WalletLedgerService
{
    public function createCreditEntry(Wallet $wallet, User $user, float $amount, float $openingBalance, float $closingBalance,WalletLedgerType $type, string $referenceType, int $referenceId): void 
    {
        WalletLedger::create([
            'transaction_uuid' => Str::uuid(),
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'type' => $type->value,
            'direction' => 'credit',
            'amount' => $amount,
            'opening_balance' => $openingBalance,
            'closing_balance' => $closingBalance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'status' => 'success',
        ]);
    }

    public function createDebitEntry(Wallet $wallet, User $user, float $amount, float $openingBalance, float $closingBalance, WalletLedgerType $type, string $referenceType, int $referenceId): void 
    {
        WalletLedger::create([
            'transaction_uuid' => Str::uuid(),
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'type' => $type->value,
            'direction' => 'debit',
            'amount' => $amount,
            'opening_balance' => $openingBalance,
            'closing_balance' => $closingBalance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'status' => 'success',
        ]);
    }
}