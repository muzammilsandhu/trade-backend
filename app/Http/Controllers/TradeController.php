<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Position;
use App\Models\Transaction;
use App\Models\Activity;

class TradeController extends Controller
{
  public function store(Request $req) {
    $data = $req->validate([
      'symbol'    => 'required|string',
      'side'      => 'required|in:BUY,SELL',
      'qty'       => 'required|numeric|min:0.00000001',
      'priceUsd'  => 'required|numeric|min:0.00000001',
    ]);
    $u = $req->user();
    $symbol = strtoupper($data['symbol']);
    $qty    = (float)$data['qty'];
    $priceC = (int) round($data['priceUsd'] * 100);

    return DB::transaction(function () use ($u,$symbol,$qty,$priceC) {
      if ($qty <= 0) abort(422, 'Invalid qty');

      if (request('side') === 'BUY') {
        $cost = (int) round($qty * $priceC);
        if ($u->balance < $cost) abort(400, 'Insufficient funds');

        $pos = Position::firstOrCreate(
          ['user_id'=>$u->id, 'symbol'=>$symbol],
          ['qty'=>0, 'avg_price_cents'=>$priceC, 'last_cents'=>$priceC]
        );

        $oldQty  = (float)$pos->qty;
        $newQty  = $oldQty + $qty;
        $newAvgC = (int) round(($pos->avg_price_cents * $oldQty + $priceC * $qty) / max($newQty, 1e-12));

        $pos->qty = $newQty;
        $pos->avg_price_cents = $newAvgC;
        $pos->last_cents = $priceC;
        $pos->save();

        $u->balance -= $cost; $u->save();

        Activity::create(['user_id'=>$u->id, 'text'=>"BUY {$qty} {$symbol} @ ".number_format($priceC/100,2)]);
        Transaction::create([
          'user_id'=>$u->id, 'type'=>'Trade', 'method'=>'Market',
          'amount_cents'=>-$cost, 'status'=>'completed', 'note'=>"BUY {$symbol}"
        ]);

        return response()->json(['ok'=>true]);
      }

      // SELL
      $pos = Position::where('user_id',$u->id)->where('symbol',$symbol)->lockForUpdate()->first();
      if (!$pos || $pos->qty <= 0) abort(400, 'No position');

      $sellQty = min($qty, (float)$pos->qty);
      $proceeds = (int) round($sellQty * $priceC);

      $pos->qty = (float)$pos->qty - $sellQty;
      $pos->last_cents = $priceC;
      if ($pos->qty <= 0) $pos->delete(); else $pos->save();

      $u->balance += $proceeds; $u->save();

      Activity::create(['user_id'=>$u->id, 'text'=>"SELL {$sellQty} {$symbol} @ ".number_format($priceC/100,2)]);
      Transaction::create([
        'user_id'=>$u->id, 'type'=>'Trade', 'method'=>'Market',
        'amount_cents'=>$proceeds, 'status'=>'completed', 'note'=>"SELL {$symbol}"
      ]);

      return response()->json(['ok'=>true]);
    });
  }
}
