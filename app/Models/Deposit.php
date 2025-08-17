<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Deposit extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'method',   // 'bank_transfer' | 'wallet'
        'amount',   // cents (int)
        'fee',      // cents (int)
        'net',      // cents (int)
        'status',   // 'pending' | 'succeeded' | 'failed'
        'reference',
    ];

    protected $casts = [
        'amount' => 'integer',
        'fee'    => 'integer',
        'net'    => 'integer',
    ];

    // Hide internal pointers from API responses if you prefer
    protected $hidden = [
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
