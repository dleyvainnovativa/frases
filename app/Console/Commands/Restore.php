<?php

namespace App\Console\Commands;

use App\Services\System\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('app:restore {file : Name of a copy in storage/app/private/backups, or the path of a ZIP} {--force : Do not ask}')]
#[Description('Replace the database with a backup and put its images back')]
class Restore extends Command
{
    public function handle(BackupService $backups): int
    {
        $path = $backups->path($this->argument('file')) ?? $this->argument('file');

        if (! is_file($path)) {
            $this->components->error("There is no file at $path.");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->components->confirm('This erases the current database and replaces it with the backup. Continue?')) {
            return self::FAILURE;
        }

        // Copied first, because making the safety copy may delete the oldest one.
        $source = tempnam(sys_get_temp_dir(), 'restore');
        copy($path, $source);
        $this->callSilently('down');

        try {
            $safety = $backups->create();
            $this->components->info("The current data was saved first in $safety");
            $backups->restore($source);
            $this->call('migrate', ['--force' => true]);
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        } finally {
            unlink($source);
            $this->callSilently('up');
        }

        $this->components->info('The backup was restored.');

        return self::SUCCESS;
    }
}
