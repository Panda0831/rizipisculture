<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class DashboardCache
{
    public function remember(int $userId, \Closure $callback): array
    {
        return Cache::remember($this->key($userId), now()->addMinute(), $callback);
    }

    public function forget(int $userId): void
    {
        Cache::forget($this->key($userId));
    }

    private function key(int $userId): string
    {
        return 'dashboard:stats:user:'.$userId;
    }
}
