<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Product;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_order_deducts_wallet_balance(): void
    {
        $user = User::factory()->create();

        Wallet::factory()->create([
            'user_id' => $user->id,
            'available_balance' => 5000,
        ]);

        $product = Product::factory()->create([
            'price' => 1000,
            'inventory_quantity' => 10
        ]);

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->postJson('/api/orders', [
            'products' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2
                ]
            ]
        ], [
            'Authorization' => 'Bearer '.$token,
            'X-API-KEY' => config('services.api_security.key'),
            'Idempotency-Key' => (string) \Str::uuid(),
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id
        ]);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'available_balance' => 3000
        ]);
    }
}
