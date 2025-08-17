<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\Transaction;

class TransactionController extends Controller
{
    // POST /api/checkout/safepay   (auth:sanctum)
    public function create(Request $req)
    {
        $data = $req->validate([
            'items' => 'required|array|min:1',
            'items.*.name'  => 'required|string',
            'items.*.price' => 'required|integer',        // PKR minor (paisa)
            'items.*.qty'   => 'required|integer|min:1',
            'currency'      => 'nullable|string|size:3',
        ]);

        $amount = collect($data['items'])->sum(fn($i) => $i['price'] * $i['qty']);
        $currency = strtoupper($data['currency'] ?? 'PKR');

        $reference = Str::ulid();

        $tx = Transaction::create([
            'user_id'  => optional($req->user())->id,
            'reference'=> $reference,
            'amount'   => $amount,
            'currency' => $currency,
            'status'   => 'pending',
            'gateway'  => 'safepay',
        ]);

        $resp = Http::withToken(env('SAFEPAY_SECRET'))
            ->post(rtrim(env('SAFEPAY_BASE', 'https://sandbox.api.getsafepay.com'), '/').'/order', [
                'amount'               => $tx->amount,
                'currency'             => $tx->currency,
                'description'          => 'Transaction '.$tx->reference,
                'merchant_checkout_id' => $tx->reference,
                'redirect_url'         => rtrim(env('FRONTEND_URL'), '/')."/checkout/success?ref={$tx->reference}",
                'cancel_url'           => rtrim(env('FRONTEND_URL'), '/')."/checkout/cancel?ref={$tx->reference}",
            ]);

        if (!$resp->ok()) {
            return response()->json([
                'error' => 'safepay_session_failed',
                'details' => $resp->json(),
            ], 502);
        }

        $json = $resp->json();

        $tx->update([
            'gateway_payment_id' => data_get($json, 'data.id')
        ]);

        return response()->json([
            'reference'   => $tx->reference,
            'checkoutUrl' => data_get($json, 'data.links.checkout') ?? data_get($json, 'data.checkout_url'),
        ]);
    }

    // POST /api/webhooks/safepay   (PUBLIC)
    public function webhook(Request $req)
    {
        $event = $req->all();
        $status = data_get($event, 'data.status');
        $ref    = data_get($event, 'data.merchant_checkout_id');
        $gid    = data_get($event, 'data.id');

        if ($ref) {
            $tx = Transaction::where('reference', $ref)->first();
            if ($tx) {
                if (in_array(strtolower((string)$status), ['paid','succeeded','completed'])) {
                    $tx->update(['status'=>'paid','gateway_payment_id'=>$gid ?? $tx->gateway_payment_id]);
                } elseif (in_array(strtolower((string)$status), ['failed','canceled','cancelled'])) {
                    $tx->update(['status'=>'failed','gateway_payment_id'=>$gid ?? $tx->gateway_payment_id]);
                }
            }
        }
        return response('OK', 200);
    }

    // GET /api/transactions/{reference}   (auth:sanctum)
    public function show(string $reference)
    {
        $tx = Transaction::where('reference', $reference)->firstOrFail();
        return response()->json($tx);
    }
}
