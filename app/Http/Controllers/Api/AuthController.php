<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Register a new customer account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            ...$request->validated(),
            'role' => User::ROLE_CUSTOMER,
        ]);

        return $this->authenticatedResponse($user, 'Registrasi berhasil.', 201);
    }

    /**
     * Authenticate a user and issue a Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $this->error('Email atau password salah.', 401);
        }

        return $this->authenticatedResponse($user, 'Login berhasil.');
    }

    /**
     * Revoke the token used for the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return $this->success('Logout berhasil.');
    }

    /**
     * Build the authentication response payload.
     */
    private function authenticatedResponse(User $user, string $message, int $status = 200): JsonResponse
    {
        return $this->success($message, [
            'user' => (new UserResource($user))->resolve(),
            'token' => $user->createToken('api-token')->plainTextToken,
            'token_type' => 'Bearer',
        ], $status);
    }
}
