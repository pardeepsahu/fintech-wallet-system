<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'wallet_id' => $this->id,
            'available_balance' => $this->available_balance,
            'locked_balance' => $this->locked_balance,
            'version' => $this->version,
            'updated_at' => $this->updated_at,
        ];
    }
}