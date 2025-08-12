<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model {
  public $timestamps = false;
  protected $fillable = ['user_id','time','text'];
  protected $casts = ['time' => 'datetime'];
  public function user(){ return $this->belongsTo(User::class); }
}
