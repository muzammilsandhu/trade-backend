<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Deposit extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id','method','amount','fee','net','status',
        'reference','stripe_pi_id','metadata',
    ];

    protected $casts = [
        'amount'   => 'integer', // cents
        'fee'      => 'integer', // cents
        'net'      => 'integer', // cents
        'metadata' => 'array',
    ];

    // Hide internal pointers from API responses if you prefer
    protected $hidden = [
        'user_id', 'stripe_pi_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
