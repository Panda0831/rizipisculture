<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\OxygenCritiqueNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class StoreCriticalOxygenNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @param array<string, mixed> $details */
    public function __construct(public int $userId, public array $details)
    {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        User::query()->findOrFail($this->userId)
            ->notify(new OxygenCritiqueNotification($this->details));
    }
}
