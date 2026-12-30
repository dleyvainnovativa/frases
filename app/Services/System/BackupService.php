<?php

namespace App\Services\System;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Copies the database and the uploaded images into one ZIP with PHP alone, because
 * shared hosting may not allow mysqldump. database.sql has one statement per line
 * and can also be imported with phpMyAdmin.
 */
class BackupService
{
    /** Temporary data and reset tokens: the tables are kept, their rows are not. */
    private const WITHOUT_ROWS = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'password_reset_tokens'];

    private const IMAGES = 'documents';

    private const NAME = '/^respaldo-\d{8}-\d{6}\.zip$/';

    /** @return array<array{name: string, size: int, date: Carbon}> Newest first */
    public function all(): array
    {
        $files = array_filter(File::isDirectory($this->folder()) ? File::files($this->folder()) : [], fn ($file) => preg_match(self::NAME, $file->getFilename()));

        return collect($files)->map(fn ($file) => [
            'name' => $file->getFilename(),
            'size' => $file->getSize(),
            'date' => now()->createFromFormat('Ymd-His', substr($file->getFilename(), 9, 15)),
        ])->sortByDesc('name')->values()->all();
    }

    /** Null for anything that is not one of our own files. */
    public function path(string $name): ?string
    {
        $path = $this->folder().'/'.$name;

        return preg_match(self::NAME, $name) && File::isFile($path) ? $path : null;
    }

    /** Returns the path of the new copy. */
    public function create(): string
    {
        File::ensureDirectoryExists($this->folder(), 0700);
        $name = 'respaldo-'.now()->format('Ymd-His').'.zip';
        $sql = $this->folder().'/'.Str::uuid().'.sql';
        $partial = $this->folder()."/$name.partial";

        try {
            $this->dump($sql);
            $zip = $this->open($partial, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addFile($sql, 'database.sql');

            foreach (Storage::disk('local')->allFiles(self::IMAGES) as $file) {
                $zip->addFile(Storage::disk('local')->path($file), "files/$file");
                // Images are already compressed.
                $zip->setCompressionName("files/$file", ZipArchive::CM_STORE);
            }

            if (! $zip->close()) {
                throw new RuntimeException('The backup could not be written. Check the free disk space.');
            }

            File::move($partial, $this->folder()."/$name");
        } finally {
            File::delete([$sql, $partial]);
        }

        foreach (array_slice($this->all(), max(1, config('backup.keep'))) as $old) {
            File::delete($this->folder().'/'.$old['name']);
        }

        return $this->folder()."/$name";
    }

    /** Replaces the whole database and puts the images back. Images added since then stay on the disk. */
    public function restore(string $path): void
    {
        $zip = $this->open($path, ZipArchive::RDONLY);
        $sql = $zip->getStream('database.sql');

        if ($sql === false || rtrim((string) fgets($sql)) !== $this->header()) {
            throw new RuntimeException('That file is not a backup made by this application.');
        }

        // The last line proves that the copy is whole. It is checked before anything is erased.
        $last = '';
        while (($line = fgets($sql)) !== false) {
            $last = $line;
        }
        if (rtrim($last) !== $this->footer()) {
            throw new RuntimeException('The backup is incomplete.');
        }

        $sql = $zip->getStream('database.sql');
        $connection = DB::connection();
        $connection->getSchemaBuilder()->dropAllTables();
        $connection->unprepared('SET FOREIGN_KEY_CHECKS=0');

        try {
            while (($line = fgets($sql)) !== false) {
                if (! str_starts_with($line, '--') && trim($line) !== '') {
                    $connection->unprepared($line);
                }
            }
        } finally {
            $connection->unprepared('SET FOREIGN_KEY_CHECKS=1');
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = (string) $zip->getNameIndex($index);

            if (preg_match('~^files/('.self::IMAGES.'/\d+/[\w-]+\.\w+)$~', $entry, $match)) {
                Storage::disk('local')->writeStream($match[1], $zip->getStream($entry));
            }
        }

        $zip->close();
    }

    private function dump(string $path): void
    {
        $file = fopen($path, 'w');
        $connection = DB::connection();
        $write = function (string $line) use ($file) {
            if (fwrite($file, $line."\n") === false) {
                throw new RuntimeException('The backup could not be written. Check the free disk space.');
            }
        };

        $write($this->header());
        $write('SET FOREIGN_KEY_CHECKS=0;');

        // One transaction, so that every table shows the same moment.
        $connection->transaction(function () use ($connection, $write) {
            foreach ($connection->getSchemaBuilder()->getTables($connection->getDatabaseName()) as ['name' => $table]) {
                $create = (array) $connection->selectOne("SHOW CREATE TABLE `$table`");
                $write("DROP TABLE IF EXISTS `$table`;");
                $write(str_replace("\n", ' ', $create['Create Table']).';');

                if (! in_array($table, self::WITHOUT_ROWS, true)) {
                    $this->dumpRows($table, $write);
                }
            }
        });

        $write('SET FOREIGN_KEY_CHECKS=1;');
        $write($this->footer());
        fclose($file);
    }

    private function dumpRows(string $table, callable $write): void
    {
        $columns = DB::getSchemaBuilder()->getColumnListing($table);
        $names = implode(',', array_map(fn (string $column) => "`$column`", $columns));
        $query = DB::table($table);
        $rows = in_array('id', $columns, true) ? $query->lazyById(200) : $query->get();
        $pdo = DB::connection()->getPdo();

        foreach ($rows as $row) {
            $values = array_map(fn ($value) => match (true) {
                $value === null => 'NULL',
                is_int($value) || is_float($value) => (string) $value,
                default => $pdo->quote((string) $value),
            }, (array) $row);
            $write("INSERT INTO `$table` ($names) VALUES (".implode(',', $values).');');
        }
    }

    private function header(): string
    {
        return '-- Backup of the application, one statement per line';
    }

    private function footer(): string
    {
        return '-- End of the backup';
    }

    private function open(string $path, int $flags): ZipArchive
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is missing.');
        }

        $zip = new ZipArchive;

        return $zip->open($path, $flags) === true ? $zip : throw new RuntimeException("Could not open $path.");
    }

    private function folder(): string
    {
        return storage_path('app/private/backups');
    }
}
