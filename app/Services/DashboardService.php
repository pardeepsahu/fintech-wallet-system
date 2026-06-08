<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Models\WalletLedger;
use App\Enums\WithdrawalStatus;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public function dashboard(): array
    {
        return Cache::remember(
            'admin_dashboard',
            now()->addMinutes(1),
            function () {

                return [
                    'total_wallet_balance' => $this->totalWalletBalance(),
                    'total_processed_withdrawals' => $this->totalProcessedWithdrawals(),
                    'failed_transactions' => $this->failedTransactions(),
                    'top_users' => $this->topUsers(),
                ];
            }
        );
    }

    private function totalWalletBalance(): float
    {
        return (float) Wallet::sum('available_balance');
    }

    private function totalProcessedWithdrawals(): float
    {
        return (float) Withdrawal::where(
            'status',
            WithdrawalStatus::PROCESSED->value
        )->sum('amount');
    }

    private function failedTransactions(): int
    {
        return WalletLedger::where(
            'status',
            'failed'
        )->count();
    }

    private function topUsers(): array
    {
        return User::query()
            ->select('users.id', 'users.name')
            ->join('wallet_ledgers', 'wallet_ledgers.user_id', '=', 'users.id')
            ->selectRaw('COUNT(wallet_ledgers.id) as transactions')
            ->groupBy('users.id')
            ->orderByDesc('transactions')
            ->limit(10)
            ->get()
            ->toArray();
    }
}