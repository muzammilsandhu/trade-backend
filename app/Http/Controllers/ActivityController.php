<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Activity;

class ActivityController extends Controller
{
  public function index(Request $req) {
    $acts = Activity::where('user_id',$req->user()->id)
      ->orderBy('time','desc')->take(20)->get();

    return response()->json($acts->map(fn($a)=>[
      'id'=>$a->id,
      'time'=>$a->time->format('H:i'),
      'text'=>$a->text,
    ]));
  }
}
