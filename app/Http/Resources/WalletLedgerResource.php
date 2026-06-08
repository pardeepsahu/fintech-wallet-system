<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletLedgerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'transaction_uuid' => $this->transaction_uuid,
            'type' => $this->type,
            'direction' => $this->direction,
            'amount' => $this->amount,
            'opening_balance' => $this->opening_balance,
            'closing_balance' => $this->closing_balance,
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}