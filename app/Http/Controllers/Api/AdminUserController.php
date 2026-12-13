<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => User::orderBy('id', 'desc')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,receptionist,housekeeping,maintenance'],

        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'role'      => $data['role'],
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $user,
        ], 201);
    }

       public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        //لحماية حساب المدير العام من الإيقاف
         if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك إيقاف أو تعديل صلاحية حسابك الحالي.',
            ], 422);
        }

        $data = $request->validate([
            'role'      => ['sometimes', 'in:admin,receptionist,housekeeping,maintenance'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user->update($data);

        return response()->json([
            'success' => true,
            'data'    => $user,
        ]);
    }

}
