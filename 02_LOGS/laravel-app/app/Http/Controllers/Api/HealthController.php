<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->getPdo();

            return response()->json([
                'status' => 'ok',
                'server' => 'ok',
                'database' => 'ok',
            ]);
        } catch (Throwable) {
            return response()->json([
                'status' => 'degraded',
                'server' => 'ok',
                'database' => 'unavailable',
            ], 503);
        }
    }
}
