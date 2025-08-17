<?php

namespace App\Http\Controllers;

use App\Models\PayoutProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class PayoutProfileController extends Controller
{
  public function show(Request $req) {
    $u = $req->user();
    $p = PayoutProfile::where('user_id', $u->id)->first();

    return response()->json($p ? [
      'bankName' => $p->bank_name ?? '',
      'accountName' => $p->account_name ?? '',
      'accountNumberMasked' => $p->account_number_masked ?? '••••',
      'routingMasked' => $p->routing_masked ?? '••••',
      'currency' => $p->currency ?? 'USD',
      'verified' => (bool)$p->verified,
    ] : [
      'bankName' => '', 'accountName' => '',
      'accountNumberMasked' => '••••', 'routingMasked' => '••••',
      'currency' => 'USD', 'verified' => false,
    ]);
  }

  public function upsert(Request $req) {
    $data = $req->validate([
      'bankName' => 'required|string|max:100',
      'accountName' => 'required|string|max:100',
      'accountNumber' => 'required|string|max:64',
      'routing' => 'required|string|max:64',
      'currency' => 'in:USD,EUR,GBP,NGN,KES,UGX,INR', // extend as needed
    ]);

    $digitsAcc = preg_replace('/\D/', '', $data['accountNumber']);
    $digitsRt  = preg_replace('/\D/', '', $data['routing']);

    $accMasked = '**** **** **' . substr($digitsAcc, -2);
    $rtMasked  = '***-***' . substr($digitsRt, -2);

    $p = PayoutProfile::updateOrCreate(
      ['user_id' => $req->user()->id],
      [
        'bank_name' => $data['bankName'],
        'account_name' => $data['accountName'],
        'account_number_masked' => $accMasked,
        'routing_masked' => $rtMasked,
        // (optional) encrypt full values; remove if you won’t store them
        'account_number_enc' => Crypt::encryptString($digitsAcc),
        'routing_enc' => Crypt::encryptString($digitsRt),
        'currency' => $data['currency'] ?? 'USD',
        'verified' => false, // reset until you actually verify
      ]
    );

    return response()->json([
      'ok' => true,
      'payoutProfile' => [
        'bankName' => $p->bank_name,
        'accountName' => $p->account_name,
        'accountNumberMasked' => $p->account_number_masked,
        'routingMasked' => $p->routing_masked,
        'currency' => $p->currency,
        'verified' => (bool)$p->verified,
      ],
    ]);
  }
}
