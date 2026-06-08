<?php

namespace App\Services;

use App\Models\IdempotencyKey;

class IdempotencyService
{
    public function find(int $userId, string $key): ?IdempotencyKey 
    {
        return IdempotencyKey::where('user_id', $userId)->where('idempotency_key', $key)->first();
    }

    public function create(int $userId, string $key, string $hash): IdempotencyKey 
    {
        return IdempotencyKey::create([
            'user_id' => $userId,
            'idempotency_key' => $key,
            'request_hash' => $hash
        ]);
    }

    public function updateResponse(IdempotencyKey $idempotencyKey, array $response): void 
    {
        $idempotencyKey->update(['response_data' => $response]);
    }
}