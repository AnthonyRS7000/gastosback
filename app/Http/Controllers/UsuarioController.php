<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UsuarioController extends Controller
{
    // POST /api/register
    public function register(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:6'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $usuario = Usuario::create([
            'nombre' => $data['nombre'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $tokenName = $data['device_name'] ?? 'gastosfront';

        $token = $usuario->createToken($tokenName)->plainTextToken; // Sanctum token [page:3]

        return response()->json([
            'usuario' => $usuario,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    // POST /api/login
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ]);

        $usuario = Usuario::where('email', $data['email'])->first();

        if (! $usuario || ! Hash::check($data['password'], $usuario->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciales incorrectas.'],
            ]);
        }

        // Opcional: borrar tokens anteriores para que solo exista 1 sesión por dispositivo/usuario
        // $usuario->tokens()->delete(); // Sanctum tokens relationship [page:3]

        $token = $usuario->createToken($data['device_name'])->plainTextToken; // emitir token [page:3]

        return response()->json([
            'usuario' => $usuario,
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    // POST /api/logout  (requiere auth:sanctum)
    public function logout(Request $request)
    {
        // Revoca el token actual (o todos si prefieres)
        $request->user()->currentAccessToken()->delete(); // revocar token actual [page:3]

        return response()->json(['message' => 'Sesión cerrada']);
    }

    // GET /api/me (requiere auth:sanctum)
    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
