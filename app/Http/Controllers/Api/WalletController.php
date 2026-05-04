<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddCoinsRequest;
use App\Http\Requests\DeductCoinsRequest;
use App\Http\Requests\TransferCoinsRequest;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Throwable;

class WalletController extends Controller
{
    public function __construct(private WalletService $service) {}

    public function index(): JsonResponse
    {
        $user = auth()->user();
        $wallet = $this->service->getOrCreateWalletForUser($user);
        return response()->json(["status" => true, "message" => "Balance fetched", "data" => ['balance' => $wallet->balance]], 200);
    }

    public function add(AddCoinsRequest $request): JsonResponse
    {
        $user = auth()->user();
        $amount = $request->input('amount');

        $wallet = $this->service->addCoins($user, $amount);
        return response()->json(["status" => true, "message" => "Added coins", "data" => ['balance' => $wallet->balance]], 200);
    }

    public function deduct(DeductCoinsRequest $request): JsonResponse
    {
        $user = auth()->user();
        $amount = $request->input('amount');

        $wallet = $this->service->deductCoins($user, $amount);
        return response()->json(["status" => true, "message" => "Deducted coins", "data" => ['balance' => $wallet->balance]], 200);
    }

    public function transfer(TransferCoinsRequest $request): JsonResponse
    {
        $user = auth()->user();
        $toUserId = $request->input('to_user_id');
        $amount = $request->input('amount');

        $result = $this->service->transfer($user, $toUserId, $amount);
        return response()->json(["status" => true, "message" => "Transfer successful", "data" => ['from_balance' => $result['from']->balance, 'to_balance' => $result['to']->balance]], 200);
    }
}
