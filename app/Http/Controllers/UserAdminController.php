<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserAdminController extends Controller
{
    // GET /api/admin/users?search=alice
    public function index(Request $req)
{
    $q = User::query()
        ->select(['id','name','email','role','active','created_at'])
        ->orderBy('created_at','desc')
        ->search($req->query('search'))
        ->when($req->filled('role'), function ($qq) use ($req) {
            $qq->where('role', $req->query('role')); 
        });

    return $q->get();
}


    // PATCH /api/admin/users/{id}/toggle-active
    public function toggleActive(string $id)
    {
        $u = User::findOrFail($id);
        $u->active = !$u->active;
        $u->save();

        return $u->only(['id','name','email','role','active','created_at']);
    }

    // GET /api/admin/users/by-role/{role}
    public function getUsersByRole($role)
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'active', 'created_at'])
            ->where('role', $role)
            ->orderBy('created_at', 'desc')
            ->get();

        return $users;
    }
}
