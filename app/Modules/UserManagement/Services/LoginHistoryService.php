<?php

namespace App\Modules\UserManagement\Services;

use App\Enums\LoginStatus;
use App\Models\User;
use App\Modules\UserManagement\Models\UserLoginLog;
use Illuminate\Http\Request;

class LoginHistoryService
{
    /**
     * Record a login attempt without storing credentials or tokens.
     */
    public function record(?User $user, string $identifier, LoginStatus $status, Request $request): UserLoginLog
    {
        return UserLoginLog::create([
            'user_id' => $user?->getKey(),
            'email_attempted' => mb_substr($identifier, 0, 150),
            'status' => $status,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'logged_in_at' => $status === LoginStatus::Success ? now() : null,
        ]);
    }

    /**
     * Remove logs older than the configured retention window.
     */
    public function prune(): int
    {
        $days = (int) config('sim_serti.login_log_retention_days', 180);

        if ($days <= 0) {
            return 0;
        }

        return UserLoginLog::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();
    }
}
