<?php

namespace App\Observers;

use App\Models\User;
use App\Services\MonitoringLogService;
use Illuminate\Support\Facades\Auth;

class UserObserver
{
    public function updated(User $user): void
    {
        $changedFields = array_values(array_diff(
            array_keys($user->getChanges()),
            [
                'password',
                'remember_token',
                'email_verified_at',
                'updated_at',
            ]
        ));

        $this->recordEvent(
            'user.updated',
            'A user record was updated.',
            $user,
            ['changed_fields' => $changedFields]
        );
    }

    public function deleted(User $user): void
    {
        $this->recordEvent(
            'user.deleted',
            'A user record was deleted.',
            $user
        );
    }

    private function recordEvent(
        string $eventType,
        string $message,
        User $user,
        array $extraContext = []
    ): void {
        $request = app()->runningInConsole() ? null : request();

        app(MonitoringLogService::class)->record(
            'INFO',
            $eventType,
            $message,
            [
                'request_id' => $request?->attributes->get('request_id'),
                'method' => $request?->method(),
                'endpoint' => $request?->getPathInfo(),
                'user_id' => Auth::id(),
                'context' => array_merge([
                    'target_type' => 'user',
                    'target_id' => $user->getKey(),
                ], $extraContext),
            ]
        );
    }
}