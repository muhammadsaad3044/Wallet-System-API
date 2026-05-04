<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class WalletService
{
    public function getOrCreateWalletForUser(User $user): Wallet
    {
        return $user->wallet()->first() ?? $user->wallet()->create(['balance' => 0]);
    }

    public function addCoins(User $user, int $amount): Wallet
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Amount must be positive');
        }

        return DB::transaction(function () use ($user, $amount) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
            if (! $wallet) {
                $wallet = $this->getOrCreateWalletForUser($user);
                // re-load with lock
                $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();
            }

            $wallet->balance = $wallet->balance + $amount;
            $wallet->save();

            $wallet->transactions()->create([
                'user_id' => $user->id,
                'type' => 'credit',
                'amount' => $amount,
                'balance_after' => $wallet->balance,
            ]);

            Log::info('Wallet credited', ['user_id' => $user->id, 'amount' => $amount]);

            return $wallet;
        });
    }

    public function deductCoins(User $user, int $amount): Wallet
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Amount must be positive');
        }

        return DB::transaction(function () use ($user, $amount) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
            if (! $wallet) {
                throw new ModelNotFoundException('Wallet not found');
            }

            if ($wallet->balance < $amount) {
                throw new \RuntimeException('Insufficient balance');
            }

            $wallet->balance = $wallet->balance - $amount;
            $wallet->save();

            $wallet->transactions()->create([
                'user_id' => $user->id,
                'type' => 'debit',
                'amount' => $amount,
                'balance_after' => $wallet->balance,
            ]);

            Log::info('Wallet debited', ['user_id' => $user->id, 'amount' => $amount]);

            return $wallet;
        });
    }

    public function transfer(User $fromUser, int $toUserId, int $amount): array
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Amount must be positive');
        }

        return DB::transaction(function () use ($fromUser, $toUserId, $amount) {
            $toUser = User::find($toUserId);
            if (! $toUser) {
                throw new ModelNotFoundException('Recipient not found');
            }

            // Lock both wallets in deterministic order to avoid deadlocks
            $ids = [$fromUser->id, $toUser->id];
            sort($ids);

            $wallets = Wallet::whereIn('user_id', $ids)->lockForUpdate()->get()->keyBy('user_id');

            $fromWallet = $wallets->get($fromUser->id) ?? $this->getOrCreateWalletForUser($fromUser);
            $toWallet = $wallets->get($toUser->id) ?? $this->getOrCreateWalletForUser($toUser);

            if ($fromWallet->balance < $amount) {
                throw new \RuntimeException('Insufficient balance');
            }

            $fromWallet->balance -= $amount;
            $toWallet->balance += $amount;

            $fromWallet->save();
            $toWallet->save();

            $fromWallet->transactions()->create([
                'user_id' => $fromUser->id,
                'type' => 'transfer',
                'amount' => $amount,
                'balance_after' => $fromWallet->balance,
                'meta' => ['to_user_id' => $toUser->id],
            ]);

            $toWallet->transactions()->create([
                'user_id' => $toUser->id,
                'type' => 'credit',
                'amount' => $amount,
                'balance_after' => $toWallet->balance,
                'meta' => ['from_user_id' => $fromUser->id],
            ]);

            Log::info('Wallet transfer', ['from' => $fromUser->id, 'to' => $toUser->id, 'amount' => $amount]);

            return [
                'from' => $fromWallet,
                'to' => $toWallet,
            ];
        });
    }
}
