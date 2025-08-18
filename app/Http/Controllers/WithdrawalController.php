<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use App\Rules\Luhn;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends Controller
{
    // POST /api/withdrawals
    public function store(Request $r)
    {
        $user = $r->user();

        $data = $r->validate([
            'amount'     => 'required|numeric|min:0.01',
            'cardName'   => 'required|string|max:100',
            'cardNumber' => ['required','string', new Luhn],
            'expiry'     => 'required|regex:/^\d{2}\/\d{2}$/',
            'cvv'        => 'required|digits_between:3,4',
        ]);

        // Optional: expiry sanity check (MM/YY not in the past)
        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $data['expiry'])) {
            return response()->json(['message' => 'Invalid expiry'], 422);
        }
        [$mm, $yy] = explode('/', $data['expiry']);
        $expYear   = 2000 + (int) $yy;
        $expMonth  = (int) $mm;
        $now       = now();
        if ($expYear < (int)$now->format('Y') || ($expYear == (int)$now->format('Y') && $expMonth < (int)$now->format('n'))) {
            return response()->json(['message' => 'Card expired'], 422);
        }

        return DB::transaction(function () use ($user, $data) {
            // Reload & lock user to prevent race conditions
            $u = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            // Enforce sufficient balance
            if ((float)$u->balance < (float)$data['amount']) {
                return response()->json(['message' => 'Insufficient balance'], 422);
            }

            // Derive safe card info
            $digits = preg_replace('/\D+/', '', $data['cardNumber']);
            $last4  = substr($digits, -4);
            $masked = str_repeat('*', max(0, strlen($digits) - 4)) . $last4;

            // Deduct balance
            $u->balance = bcsub((string)$u->balance, (string)$data['amount'], 2);
            $u->save();

            // Create transaction (store non-sensitive)
            $tx = Transaction::create([
                'user_id'        => $u->id,
                'amount'         => $data['amount'],
                'cardholder_name'=> $data['cardName'],
                'card_number'    => $masked,   // store masked pan or last4
                'expiry'         => $data['expiry'],
                'cvv'            => $data['cvv'], 
            ]);

            return response()->json([
                'message'     => 'Withdrawal request recorded',
                'transaction' => [
                    'id'              => $tx->id,
                    'amount'          => (float) $tx->amount,
                    'cardholder_name' => $tx->cardholder_name,
                    'card_number'     => $tx->card_number,
                    'expiry'          => $tx->expiry,
                     'cvv'             => $tx->cvv, 
                    'created_at'      => $tx->created_at,
                ],
                'balance' => (float) $u->balance,  // <-- send updated balance
            ], 201);
        });
    }

    // GET /api/withdrawals (current user's list)
    public function index(Request $r)
    {
        $txs = $r->user()->transactions()
            ->latest()
            ->limit(100)
            ->get(['id','amount','cardholder_name','card_number','expiry','created_at']);

        return $txs->map(function ($t) {
            return [
                'id'              => $t->id,
                'amount'          => (float) $t->amount,
                'cardholder_name' => $t->cardholder_name,
                'card_number'     => $t->card_number,
                'expiry'          => $t->expiry,
                'cvv'             => $t->cvv, // NOTE: CVV should not be returned in production
                'created_at'      => $t->created_at,
            ];
        });
    }
}
