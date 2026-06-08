<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\OrderRequest;
use App\Services\OrderService;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use App\Models\Order;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function store(OrderRequest $request): JsonResponse 
    {
        $order = $this->orderService->create(
            user: $request->user(),
            products: $request->validated('products'),
            idempotencyKey:$request->header('Idempotency-Key')
        );

        return response()->json([
            'message' => 'Order created successfully.',
            'data' => new OrderResource($order)
        ]);
    }

    public function show(Order $order, Request $request): JsonResponse 
    {
        $order = $this->orderService->show(
            user: $request->user(),
            order: $order
        );

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
        ]);
    }
}
