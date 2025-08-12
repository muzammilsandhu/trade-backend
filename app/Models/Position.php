<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Position extends Model {
  protected $fillable = ['user_id','symbol','qty','avg_price_cents','last_cents'];
  protected $casts = ['qty' => 'decimal:8'];
  public function user(){ return $this->belongsTo(User::class); }
}
