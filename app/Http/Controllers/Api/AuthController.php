<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required','string','max:255'],
            'email'    => ['required','email','unique:users,email'],
            'password' => ['required', Password::min(8)],
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'rol'      => 'user',
        ]);

        // token personal (para consumir desde Postman/Blade/JS)
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user'  => ['id'=>$user->id, 'name'=>$user->name, 'email'=>$user->email, 'rol'=>$user->rol],
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required','email'],
            'password' => ['required','string'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message'=>'Credenciales inválidas'], 401);
        }

        // Invalida tokens anteriores si quieres (opcional):
        // $user->tokens()->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        return [
            'user'  => ['id'=>$user->id, 'name'=>$user->name, 'email'=>$user->email, 'rol'=>$user->rol],
            'token' => $token,
        ];
    }

    public function me(Request $request)
    {
        $u = $request->user();
        return ['id'=>$u->id, 'name'=>$u->name, 'email'=>$u->email, 'rol'=>$u->rol];
    }

    public function logout(Request $request)
    {
        // Revoca el token actual
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message'=>'Logout OK']);
    }
}

