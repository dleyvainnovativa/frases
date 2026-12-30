<?php

namespace App\Services\System;

use App\Services\AI\OpenAIService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Tells whether the parts that work out of sight are still running. */
class HealthService
{
    private const SCHEDULER = 'health:scheduler';

    private const WORKER = 'health:worker';

    public function __construct(private BackupService $backups, private OpenAIService $openAi) {}

    public static function schedulerRan(): void
    {
        Cache::forever(self::SCHEDULER, now()->timestamp);
    }

    /** Called on every turn of the worker's loop, so it writes at most twice a minute. */
    public static function workerRan(): void
    {
        static $last = 0;

        if (time() - $last >= 30) {
            Cache::forever(self::WORKER, $last = time());
        }
    }

    /** @return array<array{name: string, ok: bool, detail: string}> */
    public function checks(): array
    {
        $backup = $this->backups->all()[0]['date'] ?? null;
        $failed = DB::table('failed_jobs')->count();

        return [
            $this->recent('Tareas programadas', self::SCHEDULER, 'No han corrido. Revise el cron de schedule:run.'),
            $this->recent('Trabajos en segundo plano', self::WORKER, 'No han corrido. Revise el cron de queue:work.'),
            ['name' => 'Respaldo diario', 'ok' => $backup?->gt(now()->subHours(26)) ?? false, 'detail' => $backup ? 'El último es del '.$backup->format('d/m/Y H:i').'.' : 'Todavía no hay ninguno.'],
            ['name' => 'Trabajos con error', 'ok' => $failed === 0, 'detail' => $failed === 0 ? 'Ninguno.' : "Hay $failed por revisar."],
            ['name' => 'Clave de OpenAI', 'ok' => $this->openAi->isConfigured(), 'detail' => $this->openAi->isConfigured() ? 'Configurada en el servidor.' : 'Falta OPENAI_API_KEY en el archivo .env.'],
            ['name' => 'Avisos de errores por correo', 'ok' => filled(config('app.alert_email')), 'detail' => filled(config('app.alert_email')) ? 'Se envían a '.config('app.alert_email').'.' : 'Indique un correo en Configuración.'],
        ];
    }

    private function recent(string $name, string $key, string $missing): array
    {
        $time = Cache::get($key);
        $date = $time ? Carbon::createFromTimestamp($time, config('app.timezone')) : null;

        return ['name' => $name, 'ok' => $date?->gt(now()->subMinutes(15)) ?? false, 'detail' => $date ? 'Última vez: '.$date->format('d/m/Y H:i').'.' : $missing];
    }
}
