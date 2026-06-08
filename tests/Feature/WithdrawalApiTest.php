<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Wallet;

class WithdrawalApiTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_user_can_request_withdrawal(): void
    {
        $user = User::factory()->create();

        Wallet::factory()->create([
            'user_id' => $user->id,
            'available_balance' => 5000,
        ]);

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->postJson('/api/wallet/withdrawal', [
            'amount' => 1000
        ], [
            'Authorization' => 'Bearer '.$token,
            'X-API-KEY' => config('services.api_security.key'),
            'Idempotency-Key' => (string) \Str::uuid(),
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('withdrawals', [
            'user_id' => $user->id,
            'amount' => 1000,
        ]);
    }
}
