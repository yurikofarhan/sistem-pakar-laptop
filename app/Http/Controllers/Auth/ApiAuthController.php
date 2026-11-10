<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * REST API Authentication Controller.
 *
 * Menggunakan Laravel Sanctum Personal Access Token (Bearer Token).
 * Terpisah dari autentikasi session web (Inertia).
 * Semua endpoint prefixed /api/auth/*.
 */
class ApiAuthController extends Controller
{
    /**
     * Register a new user.
     *
     * Registrasi publik selalu menetapkan role 'user'.
     * Tidak pernah memberikan role 'admin' melalui API.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => 'user',
            'password' => Hash::make($validated['password']),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registration successful.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    /**
     * Authenticate user and issue Sanctum token.
     *
     * Tidak menggunakan middleware 'guest' karena konsumen API (mis. mobile,
     * frontend terpisah) mungkin perlu re-authenticate tanpa konflik session.
     * Session web (Inertia) TIDAK terganggu — Auth::attempt di guard 'web'
     * tidak dijalankan di sini.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials are incorrect.',
            ], 401);
        }

        // Buat token Personal Access Token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ], 200);
    }

    /**
     * Revoke the current token (logout dari API saja).
     *
     * Hanya mencabut token yang sedang digunakan.
     * Session web (Inertia) tidak disentuh.
     */
    public function logout(Request $request): JsonResponse
    {
        // currentAccessToken() adalah token yang dikirim dengan request ini.
        // Revoke hanya token ini, bukan semua token milik user.
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ], 200);
    }

    /**
     * Return the authenticated user's profile.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new UserResource($request->user()),
        ]);
    }
}
