<?php

use App\Jobs\AdvanceGenerations;
use App\Models\SystemError;
use App\Services\System\BackupService;
use App\Services\System\HealthService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Closures run inside the scheduler process. Schedule::command() would need
// proc_open, which Hostinger disables by default on shared plans.
Schedule::call(fn () => Artisan::call('auth:clear-resets'))->daily()->name('clear-password-resets');
Schedule::call(fn () => Artisan::call('queue:prune-failed', ['--hours' => 720]))->daily()->name('prune-failed-jobs');
Schedule::call(fn () => AdvanceGenerations::resume())->everyMinute()->name('resume-ai-work');
Schedule::call(fn () => HealthService::schedulerRan())->everyMinute()->name('health');
Schedule::call(fn () => app(BackupService::class)->create())->dailyAt('03:30')->name('backup');
Schedule::call(fn () => SystemError::where('last_seen_at', '<', now()->subDays(60))->delete())->daily()->name('prune-errors');
