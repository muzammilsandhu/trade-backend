<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'reference', 'amount', 'currency', 'status',
        'gateway', 'gateway_payment_id',
    ];
}
