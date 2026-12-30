<?php

namespace App\Console\Commands;

use App\Services\System\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:backup')]
#[Description('Copy the database and the images into one ZIP')]
class Backup extends Command
{
    public function handle(BackupService $backups): int
    {
        $path = $backups->create();
        $this->components->info('Saved '.$path.' ('.number_format(filesize($path) / 1024).' KB)');

        return self::SUCCESS;
    }
}
