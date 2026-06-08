<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletLedger extends Model
{
    protected $fillable = [
        'transaction_uuid',
        'wallet_id',
        'user_id',
        'type',
        'direction',
        'amount',
        'opening_balance',
        'closing_balance',
        'reference_type',
        'reference_id',
        'status',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'amount' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'closing_balance' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($ledger) {
            $ledger->transaction_uuid = (string) \Str::uuid();
        });
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
