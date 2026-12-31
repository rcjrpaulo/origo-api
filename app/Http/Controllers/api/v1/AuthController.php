<?php

declare(strict_types=1);

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\api\v1\auth\LoginRequest;
use App\Http\Requests\api\v1\auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return response()->json(['user' => $user]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        if (Auth::attempt($request->validated())) {
            $user = User::where('email', $request->email)->first();
            $token = $user->createToken('token-name');

            return response()->json(['token' => $token->plainTextToken], 200);
        }

        throw ValidationException::withMessages([
            'error' => 'The credentials sent are incorrect.',
        ]);
    }

    public function logout(): JsonResponse
    {
        // desativa apenas do token passado
        request()->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }

    public function logoutAllDevices(): JsonResponse
    {
        // desativa todos os tokens do usuário (desloga de web, mobile, etc)
        auth()->user()->tokens()->delete();

        return response()->json(null, 204);
    }

    public function user(): JsonResponse
    {
        return response()->json(['user' => auth()->user()]);
    }
}
