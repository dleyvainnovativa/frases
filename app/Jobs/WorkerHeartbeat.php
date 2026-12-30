<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/** Lets the server check confirm that a real worker is taking jobs. */
class WorkerHeartbeat implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $key) {}

    public function handle(): void
    {
        Cache::put($this->key, getmypid(), now()->addMinutes(5));
    }
}
