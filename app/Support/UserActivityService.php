<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class UserActivityService
{
    public function addActivityForCurrentUser(
        ?string $module = null,
        ?int $moduleRefId = null,
        ?string $message = null,
    ): ActivityLog {
        $userId = (int) Auth::guard('web')->id();

        if ($userId < 1) {
            throw new InvalidArgumentException('A signed-in tenant user is required.');
        }

        return $this->addActivity($userId, $module, $moduleRefId, $message);
    }

    public function addActivity(
        int $userId,
        ?string $module = null,
        ?int $moduleRefId = null,
        ?string $message = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $userId,
            'module' => $module,
            'module_ref_id' => $moduleRefId,
            'message' => $message,
        ]);
    }

    public function retrieveActivities(
        ?string $module = null,
        ?int $moduleRefId = null,
        ?int $userId = null,
        int $limit = 50,
    ): Collection {
        if ($limit < 1) {
            throw new InvalidArgumentException('The activity limit must be at least 1.');
        }

        $query = ActivityLog::query();

        if ($module !== null) {
            $query->where('module', $module);
        }

        if ($moduleRefId !== null) {
            $query->where('module_ref_id', $moduleRefId);
        }

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function getRecentActivities(int $limit = 50): Collection
    {
        return $this->retrieveActivities(limit: $limit);
    }
}
