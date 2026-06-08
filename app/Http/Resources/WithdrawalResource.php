<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'withdrawal_number' => $this->withdrawal_number,
            'amount' => $this->amount,
            'status' => $this->status,
            'retry_count' => $this->retry_count,
            'processed_at' => $this->processed_at,
            'created_at' => $this->created_at,
        ];
    }
}