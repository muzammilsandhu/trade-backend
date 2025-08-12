<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayoutProfile extends Model
{
  protected $fillable = [
    'user_id','bank_name','account_name',
    'account_number_masked','routing_masked',
    'account_number_enc','routing_enc','currency','verified'
  ];
}
