<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class TransactionsController extends Controller
{
    public function index(): JsonResponse
    {
        $user = auth()->user();
        $transactions = $user->wallet()->first()?->transactions()->latest()->get() ?? collect();

        return response()->json(["status" => true, "message" => "Transactions fetched", "data" => ['transactions' => $transactions]], 200);
    }
}
