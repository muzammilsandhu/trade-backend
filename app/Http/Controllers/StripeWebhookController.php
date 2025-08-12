<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        $payload   = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret    = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (\Throwable $e) {
            return response('Invalid signature', 400);
        }

        switch ($event->type) {
            case 'payment_intent.succeeded': {
                /** @var \Stripe\PaymentIntent $pi */
                $pi = $event->data->object;
                $depositId = $pi->metadata->deposit_id ?? null;

                if ($depositId) {
                    DB::transaction(function () use ($depositId) {
                        $dep = Deposit::whereKey($depositId)->lockForUpdate()->first();
                        if ($dep && $dep->status !== 'succeeded') {
                            $dep->user()->increment('balance', $dep->net);
                            $dep->update(['status' => 'succeeded']);
                        }
                    });
                }
                break;
            }

            case 'payment_intent.payment_failed':
            case 'payment_intent.canceled': {
                /** @var \Stripe\PaymentIntent $pi */
                $pi = $event->data->object;
                $depositId = $pi->metadata->deposit_id ?? null;
                if ($depositId) {
                    Deposit::whereKey($depositId)
                        ->where('status', 'pending')
                        ->update(['status' => 'failed']);
                }
                break;
            }
        }

        return response()->json(['received' => true]);
    }
}
