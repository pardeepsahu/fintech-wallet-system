<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WithdrawalRequest;
use App\Http\Resources\WithdrawalResource;
use App\Services\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawalService) {}

    public function withdrawal(WithdrawalRequest $request): JsonResponse 
    {
        $withdrawal = $this->withdrawalService->request(
            user: $request->user(),
            amount: $request->amount
        );

        return response()->json([
            'success' => true,
            'data' => new WithdrawalResource($withdrawal)
        ]);
    }
}
