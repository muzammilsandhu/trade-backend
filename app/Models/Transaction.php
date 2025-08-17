<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model {
  public $timestamps = false;
  protected $fillable = ['user_id','time','type','method','amount_cents','status','note'];
  protected $casts = ['time' => 'datetime'];
  public function user(){ return $this->belongsTo(User::class); }
}
