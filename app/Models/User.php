<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

        protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'active', 
        'balance',
        'credit_score',
    ];
    protected $attributes = [
        'role'   => 'user',
        'active' => true,
        'balance'=> 0, 
        'credit_score' => 100,
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'active'            => 'boolean', 
            'balance'           => 'decimal:2',
            'credit_score'      => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function scopeActive($q)
    {
        return $q->where('active', true);
    }

    public function scopeSearch($q, ?string $term)
    {
        if (!$term) return $q;
        return $q->where(function ($qq) use ($term) {
            $qq->where('name', 'like', "%{$term}%")
               ->orWhere('email', 'like', "%{$term}%");
        });
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
