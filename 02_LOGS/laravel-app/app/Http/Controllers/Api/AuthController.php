<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MonitoringLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private MonitoringLogService $logs
    ) {}

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {

            $this->logs->record(
                'WARNING',
                'auth.login.failed',
                'Failed login attempt.',
                [
                    'request_id' => $request->attributes->get('request_id'),
                    'method' => $request->method(),
                    'endpoint' => $request->getPathInfo(),
                    'status_code' => 401,
                    'context' => [
                        'reason' => 'invalid_credentials',
                    ],
                ]
            );

            return response()->json([
                'message' => 'Credenciales incorrectas.',
            ], 401);
        }

        $token = $user->createToken('monitoring-api')->plainTextToken;

        $this->logs->record(
            'INFO',
            'auth.login.success',
            'User logged in successfully.',
            [
                'request_id' => $request->attributes->get('request_id'),
                'method' => $request->method(),
                'endpoint' => $request->getPathInfo(),
                'status_code' => 200,
                'user_id' => $user->id,
            ]
        );

        return response()->json([
            'message' => 'Inicio de sesión correcto.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $userId = $user->id;

        $user->currentAccessToken()->delete();

        $this->logs->record(
            'INFO',
            'auth.logout',
            'User logged out successfully.',
            [
                'request_id' => $request->attributes->get('request_id'),
                'method' => $request->method(),
                'endpoint' => $request->getPathInfo(),
                'status_code' => 200,
                'user_id' => $userId,
            ]
        );

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }
}