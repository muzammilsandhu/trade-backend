<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\PayoutProfile;

class FinancialController extends Controller
{
    public function index(Request $req)
    {
        $u = $req->user();

        $page = max(1, (int)$req->query('page', 1));
        $size = max(1, min(100, (int)$req->query('size', 8)));
        $skip = ($page - 1) * $size;

        $q = Transaction::where('user_id', $u->id)
            ->orderBy('time', 'desc')
            ->orderBy('id', 'desc');

        $total = (clone $q)->count();
        $txns  = $q->skip($skip)->take($size)->get();

        $todayProfit = 0;
        $grossProfit = 0;
        $pendingClr  = 0;

        $payout = PayoutProfile::where('user_id', $u->id)->first();

        // NEW: flag to let FE set score=100 after any successful deposit
        $hasAnyCompletedDeposit = Transaction::where('user_id', $u->id)
            ->where('type', 'deposit')
            ->where('status', 'completed')
            ->exists();

        return response()->json([
            'summary' => [
                'balance'           => ($u->balance ?? 0) / 100,
                'todayProfit'       => $todayProfit,
                'grossProfit'       => $grossProfit,
                'withdrawable'      => (($u->balance ?? 0) - $pendingClr) / 100,
                'pendingClearance'  => $pendingClr / 100,
                'hasAnyCompletedDeposit' => $hasAnyCompletedDeposit, // NEW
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
                'time'   => $t->time,
                'type'   => $t->type,
                'method' => $t->method,
                'amount' => $t->amount_cents / 100,
                'status' => $t->status,
                'note'   => $t->note,
            ]),

            'page'  => $page,
            'size'  => $size,
            'total' => $total,
        ]);
    }
}
