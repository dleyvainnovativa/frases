<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemError;
use App\Services\System\BackupService;
use App\Services\System\HealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SystemController extends Controller
{
    public function index(HealthService $health, BackupService $backups): View
    {
        Gate::authorize('administer');

        return view('admin.system', [
            'checks' => $health->checks(),
            'errors_seen' => SystemError::latest('last_seen_at')->limit(50)->get(),
            'jobs' => DB::table('failed_jobs')->latest('id')->limit(50)->get()->map(fn ($job) => (object) [
                'uuid' => $job->uuid,
                'name' => class_basename(json_decode($job->payload, true)['displayName'] ?? ''),
                'date' => now()->parse($job->failed_at),
                'reason' => Str::limit(Str::before($job->exception, "\n"), 250),
            ]),
            'backups' => $backups->all(),
        ]);
    }

    public function clearErrors(): RedirectResponse
    {
        Gate::authorize('administer');
        SystemError::query()->delete();

        return back()->with('status', 'La lista de errores quedó vacía.');
    }

    public function retryJob(string $uuid): RedirectResponse
    {
        $this->failedJob($uuid);
        Artisan::call('queue:retry', ['id' => [$uuid]]);

        return back()->with('status', 'El trabajo se intentará de nuevo.');
    }

    public function forgetJob(string $uuid): RedirectResponse
    {
        $this->failedJob($uuid);
        app('queue.failer')->forget($uuid);

        return back()->with('status', 'El trabajo se quitó de la lista.');
    }

    public function backup(BackupService $backups): RedirectResponse
    {
        Gate::authorize('administer');
        $backups->create();

        return back()->with('status', 'El respaldo se creó. Descárguelo y guárdelo fuera del servidor.');
    }

    public function download(BackupService $backups, string $name): BinaryFileResponse
    {
        Gate::authorize('administer');

        return response()->download($backups->path($name) ?? abort(404), headers: ['Cache-Control' => 'no-store, private']);
    }

    private function failedJob(string $uuid): void
    {
        Gate::authorize('administer');
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
    }
}
