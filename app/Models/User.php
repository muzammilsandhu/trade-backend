<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /** Mass-assignable fields */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'active',           // ← add this
    ];

    /** Default attribute values (useful when creating users programmatically) */
    protected $attributes = [
        'role'   => 'user',
        'active' => true,
    ];

    /** Hidden when serialized */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Casts */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'active'            => 'boolean', // ← add this
            // 'role'            => RoleEnum::class, // optional if you add a PHP enum later
        ];
    }

    /** Helpers */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Scopes */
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
}
