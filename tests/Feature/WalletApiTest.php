<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Wallet;

class WalletApiTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_wallet_topup(): void
    {
        $user = User::factory()->create();

        Wallet::factory()->create([
            'user_id' => $user->id,
            'available_balance' => 0,
        ]);

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->postJson('/api/wallet/topup', [
            'amount' => 1000
        ], [
            'Authorization' => 'Bearer '.$token,
            'X-API-KEY' => config('services.api_security.key'),
            'Idempotency-Key' => (string) \Str::uuid(),
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'available_balance' => 1000
        ]);
    }
}
