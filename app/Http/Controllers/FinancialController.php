<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\PayoutProfile; // <-- add this

class FinancialController extends Controller
{
    public function index(Request $req)
    {
        $u = $req->user();

        $page = max(1, (int)$req->query('page', 1));
        $size = max(1, min(100, (int)$req->query('size', 8)));
        $skip = ($page - 1) * $size;

        $q = Transaction::where('user_id', $u->id)->orderBy('time', 'desc');
        $total = (clone $q)->count();
        $txns  = $q->skip($skip)->take($size)->get();

        // TODO: compute these if/when you track realized/unrealized P&L
        $todayProfit = 0;
        $grossProfit = 0;
        $pendingClr  = 0;

        // Pull the saved payout profile (masked values for display)
        $payout = PayoutProfile::where('user_id', $u->id)->first();

        return response()->json([
            'summary' => [
                'balance'           => $u->balance / 100,
                'todayProfit'       => $todayProfit,
                'grossProfit'       => $grossProfit,
                'withdrawable'      => ($u->balance - $pendingClr) / 100,
                'pendingClearance'  => $pendingClr / 100,
            ],

            'payoutProfile' => $payout ? [
                'bankName'            => $payout->bank_name ?? '',
                'accountName'         => $payout->account_name ?? '',
                'accountNumberMasked' => $payout->account_number_masked ?? '••••',
                'routingMasked'       => $payout->routing_masked ?? '••••',
                'currency'            => $payout->currency ?? 'USD',
                'verified'            => (bool) $payout->verified,
            ] : [
                'bankName'            => '',
                'accountName'         => '',
                'accountNumberMasked' => '••••',
                'routingMasked'       => '••••',
                'currency'            => 'USD',
                'verified'            => false,
            ],

            'limits' => [
                'dailyWithdrawLimit' => 5000,
                'minWithdraw'        => 25,
                'feePercent'         => 1,
            ],

            'transactions' => $txns->map(fn ($t) => [
                'id'     => $t->id,
                'time'   => $t->time,                 // cast to datetime in model -> JSON string
                'type'   => $t->type,
                'method' => $t->method,
                'amount' => $t->amount_cents / 100,   // USD (+/-)
                'status' => $t->status,
                'note'   => $t->note,
            ]),

            'page'  => $page,
            'size'  => $size,
            'total' => $total,
        ]);
    }
}
