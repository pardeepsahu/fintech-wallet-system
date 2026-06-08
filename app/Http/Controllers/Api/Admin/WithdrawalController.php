<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\WithdrawalResource;
use App\Models\Withdrawal;
use App\Services\WithdrawalService;
use Illuminate\Http\JsonResponse;

class WithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawalService) {}

    public function index(Request $request): JsonResponse
    {
        $withdrawal = $this->withdrawalService->list($request);

        return response()->json([
            'success' => true,
            'data' => WithdrawalResource::collection($withdrawal),
        ]);
    }

    public function approve(Withdrawal $withdrawal): JsonResponse
    {
        $withdrawal = $this->withdrawalService->approve($withdrawal);

        return response()->json([
            'success' => true,
            'message' => 'Withdrawal moved to processing queue.',
            'data' => new WithdrawalResource($withdrawal),
        ]);
    }

    public function reject(Withdrawal $withdrawal): JsonResponse
    {
        $withdrawal = $this->withdrawalService->reject($withdrawal);

        return response()->json([
            'success' => true,
            'message' => 'Withdrawal rejected successfully.',
            'data' => new WithdrawalResource($withdrawal),
        ]);
    }
}
