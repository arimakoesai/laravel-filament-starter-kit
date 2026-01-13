<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
        ]);

        $token = Auth::guard('api')->login($user);
        if ($token === false || $token === null) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate token.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Register successful',
            'data' => $this->respondWithToken($token, $request, $user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $credentials['is_active'] = true;

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user && ! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Account disabled.',
            ], 403);
        }

        $token = Auth::guard('api')->attempt($credentials);

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => $this->respondWithToken($token, $request, Auth::guard('api')->user()),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user('api');

        return response()->json([
            'success' => true,
            'message' => 'User retrieved successfully',
            'data' => (new UserResource($user))->resolve($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        JWTAuth::parseToken()->invalidate(true);

        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ], 204);
    }

    public function refresh(Request $request): JsonResponse
    {
        $token = JWTAuth::parseToken()->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Token refreshed successfully',
            'data' => $this->respondWithToken($token, $request, $request->user('api')),
        ]);
    }

    protected function respondWithToken(string $token, Request $request, ?User $user = null): array
    {
        $payload = [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'refresh_expires_in' => config('jwt.refresh_ttl') * 60,
        ];

        if ($user) {
            $payload['user'] = (new UserResource($user))->resolve($request);
        }

        return $payload;
    }
}
