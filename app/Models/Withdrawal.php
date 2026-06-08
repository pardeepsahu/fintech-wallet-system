<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $fillable = [
        'withdrawal_number',
        'user_id',
        'amount',
        'status',
        'retry_count',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($withdrawal) {
            $withdrawal->withdrawal_number = (string) \Str::uuid();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ledgerEntries()
    {
        return $this->morphMany(
            WalletLedger::class,
            'reference'
        );
    }
}
