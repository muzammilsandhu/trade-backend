<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\User;
use App\Models\Transaction;
use App\Support\Deposits as Dep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Stripe\StripeClient;

class DepositController extends Controller
{
    public function store(Request $req)
    {
        $data = $req->validate([
            'amount' => ['required','numeric','min:10','max:100000'], // USD
            'method' => ['required', Rule::in(['card','bank_transfer','wallet'])],
        ]);

        /** @var User $user */
        $user = Auth::user();

        if ($data['method'] === 'wallet' && !($user->is_admin ?? false)) {
            abort(403, 'Wallet top-up not allowed.');
        }

        $amountUsd   = (float) $data['amount'];
        $amountCents = (int) round($amountUsd * 100);
        $feeCents    = (int) round(Dep::calcFee($data['method'], $amountUsd) * 100);
        $netCents    = $amountCents - $feeCents;

        $reference = Dep::reference();

        $deposit = Deposit::create([
            'user_id'   => $user->id,
            'method'    => $data['method'],
            'amount'    => $amountCents,
            'fee'       => $feeCents,
            'net'       => $netCents,
            'status'    => $data['method'] === 'wallet' ? 'succeeded' : 'pending',
            'reference' => $reference,
        ]);

        if ($data['method'] === 'card') {
            $stripe = new StripeClient(config('services.stripe.secret'));
            $idempotencyKey = 'dep_'.$deposit->id;

            $pi = $stripe->paymentIntents->create([
                'amount'   => $amountCents,
                'currency' => 'usd',
                'automatic_payment_methods' => ['enabled' => true],
                'metadata' => [
                    'deposit_id' => (string) $deposit->id,
                    'user_id'    => (string) $user->id,
                    'reference'  => $reference,
                ],
            ], ['idempotency_key' => $idempotencyKey]);

            $deposit->update(['stripe_pi_id' => $pi->id]);

            return response()->json([
                'id'            => $reference,
                'method'        => 'card',
                'amount'        => $amountUsd,
                'fee'           => $feeCents / 100,
                'net'           => $netCents / 100,
                'eta'           => Dep::eta('card'),
                'client_secret' => $pi->client_secret,
                'instructions'  => 'Complete payment with your card.',
            ]);
        }

        if ($data['method'] === 'bank_transfer') {
            return response()->json([
                'id'           => $reference,
                'method'       => 'bank_transfer',
                'amount'       => $amountUsd,
                'fee'          => $feeCents / 100,
                'net'          => $netCents / 100,
                'eta'          => Dep::eta('bank_transfer'),
                'instructions' => sprintf(
"Send a bank transfer:
Bank: %s
Account Name: %s
Account No: %s
IBAN: %s
Amount: $%.2f
Reference (IMPORTANT): %s

We will credit your balance once received.",
                    env('BANK_NAME'),
                    env('BANK_ACCOUNT_NAME'),
                    env('BANK_ACCOUNT_NUMBER'),
                    env('BANK_IBAN'),
                    $amountUsd,
                    $reference
                ),
            ]);
        }

        // Internal instant top‑up (admin/system only)
        DB::transaction(function () use ($user, $deposit, $reference) {
            $user->increment('balance', (int)$deposit->net);

            Transaction::create([
                'user_id'      => $user->id,
                'time'         => now(),
                'type'         => 'deposit',
                'method'       => 'wallet',
                'amount_cents' => (int)$deposit->net,
                'status'       => 'completed',
                'note'         => 'Wallet top‑up '.$reference,
            ]);

            $deposit->update(['status' => 'succeeded']);
        });

        return response()->json([
            'id'           => $reference,
            'method'       => 'wallet',
            'amount'       => $amountUsd,
            'fee'          => $deposit->fee / 100,
            'net'          => $deposit->net / 100,
            'eta'          => Dep::eta('wallet'),
            'instructions' => 'Wallet top‑up successful.',
        ]);
    }

    public function show(string $reference)
    {
        $dep = Deposit::where('reference', $reference)
            ->where('user_id', \Auth::id())
            ->firstOrFail();

        return response()->json($dep);
    }
}
