<?php

namespace App\Console\Commands;

use App\Enums\PaperSize;
use App\Enums\TemplateKind;
use App\Jobs\WorkerHeartbeat;
use App\Models\DocumentTemplate;
use App\Services\Exports\PdfService;
use Closure;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

#[Signature('app:server-check {--wait=75 : Seconds to wait for the queue worker}')]
#[Description('Check that this server can run the application, its worker and PDF export')]
class ServerCheck extends Command
{
    public function handle(PdfService $pdf): int
    {
        $results = [
            $this->check('PHP 8.5 or newer', fn () => PHP_VERSION_ID >= 80500 ? PHP_VERSION : throw new RuntimeException('Found '.PHP_VERSION)),
            $this->check('PHP extensions', $this->extensions(...)),
            $this->check('Database', $this->database(...)),
            $this->check('Private storage', $this->storage(...)),
            $this->check('Queue worker', $this->worker(...)),
            $this->check('Security', $this->security(...)),
            $this->check('PDF export', fn () => $this->pdf($pdf)),
        ];

        return in_array(false, $results, true) ? self::FAILURE : self::SUCCESS;
    }

    private function check(string $name, Closure $check): bool
    {
        try {
            $this->components->twoColumnDetail($name, '<fg=green>OK</> '.$check());

            return true;
        } catch (Throwable $e) {
            $this->components->twoColumnDetail($name, '<fg=red>FAILED</>');
            $this->line('    '.Str::limit($e->getMessage(), 600));

            return false;
        }
    }

    private function extensions(): string
    {
        $missing = array_filter(['pdo_mysql', 'mbstring', 'bcmath', 'curl', 'dom', 'fileinfo', 'gd', 'openssl', 'zip'], fn ($name) => ! extension_loaded($name));

        return $missing ? throw new RuntimeException('Missing: '.implode(', ', $missing)) : '';
    }

    private function database(): string
    {
        $version = DB::selectOne('select version() as version')->version;

        $isMariaDb = str_contains($version, 'MariaDB');
        $driver = $isMariaDb ? 'mariadb' : 'mysql';

        if (version_compare($version, $isMariaDb ? '10.11' : '8.4', '<')) {
            throw new RuntimeException("Found $version. MariaDB 10.11 or MySQL 8.4 is the minimum.");
        }

        if (DB::getDriverName() !== $driver) {
            throw new RuntimeException("The server is $version, so DB_CONNECTION must be $driver.");
        }

        return $version;
    }

    private function storage(): string
    {
        $path = 'server-check/'.Str::uuid().'.txt';

        if (! Storage::put($path, 'ñ') || Storage::get($path) !== 'ñ') {
            throw new RuntimeException('Could not write and read a file on the default disk.');
        }

        Storage::delete($path);

        return '';
    }

    private function worker(): string
    {
        if (config('queue.default') === 'sync') {
            throw new RuntimeException('QUEUE_CONNECTION is "sync", so no worker is used.');
        }

        $key = 'server-check:'.Str::uuid();
        WorkerHeartbeat::dispatch($key);

        for ($second = 0; $second < (int) $this->option('wait'); $second++) {
            if ($pid = Cache::pull($key)) {
                return "process $pid";
            }

            Sleep::for(1)->second();
        }

        throw new RuntimeException('No worker took the test job. Check the cron job that runs queue:work.');
    }

    private function security(): string
    {
        if (! app()->isProduction()) {
            return 'skipped, because APP_ENV is not production';
        }

        $url = (string) config('app.url');
        $problems = array_keys(array_filter([
            'APP_DEBUG must be false' => config('app.debug'),
            'APP_URL must start with https://' => ! str_starts_with($url, 'https://'),
            'SESSION_SECURE_COOKIE must not be false' => ! config('session.secure'),
        ]));

        // The web server must serve only the public folder.
        foreach (['.env', 'storage/logs/laravel.log'] as $file) {
            if (Http::timeout(10)->get("$url/$file")->successful()) {
                $problems[] = "Anyone can open $url/$file. The domain must point to the public folder";
            }
        }

        return $problems ? throw new RuntimeException(implode('. ', $problems).'.') : '';
    }

    private function pdf(PdfService $pdf): string
    {
        $style = DocumentTemplate::where('kind', TemplateKind::Visual)->firstOrFail()->config;
        $bytes = $pdf->render('<p>Prueba: á é í ó ú ñ ¿? ¡! “comillas”</p>', PaperSize::Letter, $style, 'Prueba', config('app.name'), false);

        if (! str_starts_with($bytes, '%PDF')) {
            throw new RuntimeException('No PDF was made.');
        }

        Storage::put('server-check/prueba.pdf', $bytes);

        return Storage::path('server-check/prueba.pdf');
    }
}
