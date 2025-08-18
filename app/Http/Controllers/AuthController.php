<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $r)
    {
        $data = $r->validate([
            'name'     => 'required|string',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:6',
            'role'     => 'in:user,admin',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            // defaults from model: role=user, active=true
        ]);

        if (isset($data['role'])) {
            $user->role = $data['role'];
            $user->save();
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user'  => $user->only(['id','name','email','role','active','balance','credit_score','created_at']),
            'token' => $token,
        ], 201);
    }

    public function login(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required']);

        $user = User::where('email', $r->email)->first();

        if (!$user || !Hash::check($r->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (!$user->active) {
            return response()->json(['message' => 'Account disabled'], 403);
        }

        try {
        $token = $user->createToken('api')->plainTextToken;
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }

        return response()->json([
            'user'  => $user->only(['id','name','email','role','active','balance','credit_score','created_at']),
            'token' => $token,
        ]);
    }

    public function me(Request $r)
    {
        $u = $r->user();

        return response()->json(
            $u ? $u->only(['id','name','email','role','active','balance','credit_score','created_at']) : null
        );
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()?->delete();
        return response()->noContent();
    }
}
