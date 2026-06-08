<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WalletTopupRequest;
use App\Http\Resources\WalletLedgerResource;
use App\Http\Resources\WalletResource;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(private readonly WalletService $walletService) {}

    public function show(Request $request): WalletResource
    {
        return new WalletResource(
            $request->user()->wallet
        );
    }

    public function topup(WalletTopupRequest $request): JsonResponse 
    {
        $wallet = $this->walletService->topup(
            user: $request->user(),
            amount: $request->validated('amount'),
            idempotencyKey: $request->header('Idempotency-Key')
        );

        return response()->json([
            'message' => 'Wallet topped up successfully.',
            'data' => new WalletResource($wallet)
        ]);
    }

    public function ledgers(Request $request): JsonResponse 
    {
        $ledger = $request->user()->walletLedgers()->latest()->paginate(20);

        return response()->json([
            'data' => WalletLedgerResource::collection($ledger),
            'meta' => [
                'current_page' => $ledger->currentPage(),
                'last_page' => $ledger->lastPage(),
            ]
        ]);
    }
}