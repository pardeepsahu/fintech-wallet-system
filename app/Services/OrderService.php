<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Wallet;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\WalletService;
use App\Services\IdempotencyService;
use Illuminate\Support\Facades\Cache;

class OrderService
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly IdempotencyService $idempotencyService
    ) {}

    public function create(User $user, array $products, string $idempotencyKey): Order 
    {
        $products = collect($products)->sortBy('product_id')->values()->all();
        
        $requestHash = hash('sha256', json_encode(['user_id' => $user->id, 'products' => $products]));

        return DB::transaction(function () use ($user, $products, $idempotencyKey, $requestHash) {

            $existing = $this->idempotencyService->find($user->id, $idempotencyKey);

            if ($existing) {

                if ($existing->request_hash !== $requestHash) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => [
                            'This idempotency key was already used with a different request.'
                        ]
                    ]);
                }

                if (!empty($existing->response_data['order_id'])) {
                    return Order::findOrFail($existing->response_data['order_id']);
                }
            }

            try {
                $idempotencyRecord = $this->idempotencyService->create(userId: $user->id, key: $idempotencyKey, hash: $requestHash);
            } catch (\QueryException $e) {
                $existing = $this->idempotencyService->find($user->id, $idempotencyKey);
                if ($existing && !empty($existing->response_data['order_id'])) {
                    return Order::findOrFail($existing->response_data['order_id']);
                }

                throw ValidationException::withMessages([
                    'idempotency_key' => [
                        'Request is already being processed.'
                    ]
                ]);
            }

            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            $subtotal = 0;

            $lockedProducts = [];

            foreach ($products as $item) {

                $product = Product::where('id', $item['product_id'])->lockForUpdate()->firstOrFail();

                if ($product->inventory_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'inventory' => [
                            "Insufficient inventory for {$product->name}"
                        ]
                    ]);
                }

                $subtotal += ($product->price * $item['quantity']);

                $lockedProducts[] = [
                    'product' => $product,
                    'quantity' => $item['quantity']
                ];
            }

            if ($wallet->available_balance < $subtotal) {
                throw ValidationException::withMessages([
                    'wallet' => [
                        'Insufficient balance.'
                    ]
                ]);
            }

            $order = Order::create([
                'order_number' => Str::uuid(),
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'status' => 'PAID'
            ]);

            foreach ($lockedProducts as $item) {

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'price' => $item['product']->price,
                    'total' => $item['product']->price * $item['quantity']
                ]);

                $item['product']->decrement('inventory_quantity', $item['quantity']);
            }

            $this->walletService->debit(wallet: $wallet, user: $user, amount: $subtotal, referenceType: 'order', referenceId: $order->id);

            $this->idempotencyService->updateResponse($idempotencyRecord, ['order_id' => $order->id]);

            Cache::forget('admin_dashboard');

            return $order;
        }, 3);
    }

    public function show(User $user, Order $order): Order {

        return Order::query()
            ->with([
                'items.product'
            ])
            ->where('user_id', $user->id)
            ->findOrFail($order->id);
    }
}