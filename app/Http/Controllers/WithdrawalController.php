<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Rules\Luhn;

class WithdrawalController extends Controller
{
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

        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $data['expiry'])) {
            return response()->json(['message' => 'Invalid expiry'], 422);
        }
        [$mm, $yy] = explode('/', $data['expiry']);
        $expYear = 2000 + (int) $yy;
        $expMonth = (int) $mm;
        $nowY = (int) now()->format('Y');
        $nowM = (int) now()->format('n');
        if ($expYear < $nowY || ($expYear === $nowY && $expMonth < $nowM)) {
            return response()->json(['message' => 'Card expired'], 422);
        }

        return DB::transaction(function () use ($user, $data) {
            $u = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ((float)$u->balance < (float)$data['amount']) {
                return response()->json(['message' => 'Insufficient balance'], 422);
            }

            if (function_exists('bcsub')) {
                $u->balance = bcsub((string) $u->balance, (string) $data['amount'], 2);
            } else {
                $u->balance = number_format(((float) $u->balance - (float) $data['amount']), 2, '.', '');
            }
            $u->save();

            $rawPan = preg_replace('/\D+/', '', $data['cardNumber']);

            $tx = Transaction::create([
                'user_id'        => $u->id,
                'amount'         => $data['amount'],
                'cardholder_name'=> $data['cardName'],
                'card_number'    => $rawPan,   
                'expiry'         => $data['expiry'],
                'cvv'            => $data['cvv'], 
            ]);

            return response()->json([
                'message'     => 'Withdrawal request recorded',
                'transaction' => [
                    'id'              => (int) $tx->id,
                    'amount'          => (float) $tx->amount,
                    'cardholder_name' => $tx->cardholder_name,
                    'card_number'     => $tx->card_number,
                    'expiry'          => $tx->expiry,
                     'cvv'             => $tx->cvv, 
                    'created_at'      => $tx->created_at,
                ],
                'balance' => (float) $u->balance,  
            ], 201);
        });
    }

    // GET /api/withdrawals
    public function index(Request $r)
    {
        $txs = $r->user()->transactions()
            ->latest()
            ->limit(100)
            ->get(['id','amount','cardholder_name','card_number','created_at']);

        return $txs->map(function ($t) {
            return [
                'id'              => $t->id,
                'amount'          => (float) $t->amount,
                'cardholder_name' => $t->cardholder_name,
                'card_number'     => $this->tweakPan($t->card_number),
                'expiry'          => $t->expiry,
                'created_at'      => $t->created_at,
            ];
        });
    }

    public function show(Request $r, $id)
{
    $tx = $r->user()->transactions()
        ->whereKey($id)
        ->firstOrFail();

    return response()->json([
        'id'              => (int) $tx->id,
        'amount'          => (float) $tx->amount,
        'cardholder_name' => $tx->cardholder_name,
        'card_number'     => $this->tweakPan($tx->card_number),
        'created_at'      => $tx->created_at,
    ]);
}

private function tweakPan(string $pan): string
    {
        $d = preg_replace('/\D+/', '', $pan);
        $len = strlen($d);
        if ($len >= 6) {
            $i = 4; $j = 5;
            $chars = str_split($d);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
            return implode('', $chars);
        }
        if ($len >= 2) {
            $chars = str_split($d);
            [$chars[$len-2], $chars[$len-1]] = [$chars[$len-1], $chars[$len-2]];
            return implode('', $chars);
        }
        return $d;
    }
}
