<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MonitoringLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $this->validatedFilters($request);
        $logs = $this->applyFilters(MonitoringLog::query(), $filters)
            ->latest('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json($logs);
    }

    public function statistics(Request $request): JsonResponse
    {
        $filters = $this->validatedFilters($request);
        $requests = $this->applyFilters(
            MonitoringLog::query()->where('event_type', 'http.request'),
            $filters
        );
        $slowThreshold = (int) config('monitoring.slow_request_threshold_ms', 1000);

        return response()->json([
            'data' => [
                'total_requests' => (clone $requests)->count(),
                'successful_requests' => (clone $requests)
                    ->whereBetween('status_code', [200, 399])->count(),
                'error_requests' => (clone $requests)->where('status_code', '>=', 500)->count(),
                'average_response_ms' => round((float) ((clone $requests)->avg('duration_ms') ?? 0), 2),
                'slow_requests' => (clone $requests)
                    ->where('duration_ms', '>', $slowThreshold)->count(),
                'slow_request_threshold_ms' => $slowThreshold,
                'by_level' => $this->applyFilters(MonitoringLog::query(), $filters)
                    ->select('level', DB::raw('COUNT(*) as total'))
                    ->groupBy('level')
                    ->pluck('total', 'level'),
            ],
        ]);
    }

    public function alerts(Request $request): JsonResponse
    {
        $filters = $this->validatedFilters($request);
        $alerts = $this->applyFilters(MonitoringLog::query(), $filters)
            ->where('event_type', 'like', 'alert.%')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json($alerts);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'level' => ['nullable', 'in:DEBUG,INFO,WARNING,ERROR,CRITICAL'],
            'event_type' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) =>
                $query->where('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) =>
                $query->where('created_at', '<=', Carbon::parse($date)->endOfDay()))
            ->when($filters['level'] ?? null, fn (Builder $query, string $level) =>
                $query->where('level', $level))
            ->when($filters['event_type'] ?? null, fn (Builder $query, string $eventType) =>
                $query->where('event_type', $eventType));
    }
}
