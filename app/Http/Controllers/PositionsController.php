<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Position;

class PositionsController extends Controller
{
  public function index(Request $req) {
    $ps = Position::where('user_id',$req->user()->id)
      ->orderBy('symbol')->get(['symbol','qty','avg_price_cents','last_cents']);

    return response()->json($ps->map(fn($p)=>[
      'symbol'=>$p->symbol,
      'qty'=>(float)$p->qty,
      'avgPrice'=>$p->avg_price_cents / 100,
      'last'=>$p->last_cents / 100,
    ]));
  }
}
