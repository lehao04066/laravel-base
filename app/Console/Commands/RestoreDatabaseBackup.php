<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

class RestoreDatabaseBackup extends Command
{
    protected $signature = 'database:restore {file : Backup filename from storage/app/private/backups} {--force : Confirm that current database contents will be replaced}';

    protected $description = 'Restore a private database backup in a non-production environment';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Database restore is disabled in production.');

            return self::FAILURE;
        }
        $file = (string) $this->argument('file');
        $backupDirectory = realpath(storage_path('app/private/backups'));
        $path = realpath(storage_path('app/private/backups'.DIRECTORY_SEPARATOR.$file));
        if (! $backupDirectory || ! $path || dirname($path) !== $backupDirectory || ! is_file($path)) {
            $this->error('Backup file must be an existing file inside the private backups directory.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('This replaces the current database contents. Continue?')) {
            return self::FAILURE;
        }

        $this->info('Creating a safety backup of the current database first...');
        if (Artisan::call('database:backup') !== self::SUCCESS) {
            $this->error('Restore stopped because the current database could not be backed up.');

            return self::FAILURE;
        }
        $this->line(trim(Artisan::output()));

        $connection = config('database.default');
        $config = config("database.connections.{$connection}");
        try {
            if ($connection === 'sqlite' && str_ends_with($path, '.sqlite')) {
                DB::disconnect($connection);
                $target = $config['database'];
                $temporary = $target.'.restore-'.bin2hex(random_bytes(5));
                $previous = $target.'.pre-restore-'.bin2hex(random_bytes(5));
                if (! copy($path, $temporary)) {
                    @unlink($temporary);
                    throw new \RuntimeException('Could not stage the SQLite backup file.');
                }
                if (is_file($target) && ! rename($target, $previous)) {
                    @unlink($temporary);
                    throw new \RuntimeException('Could not move the current SQLite file aside before restore.');
                }
                if (! rename($temporary, $target)) {
                    if (is_file($previous)) {
                        @rename($previous, $target);
                    }
                    @unlink($temporary);
                    throw new \RuntimeException('Could not replace the SQLite database file.');
                }
                @unlink($target.'-wal');
                @unlink($target.'-shm');
                @unlink($previous);
                DB::purge($connection);
            } elseif (in_array($connection, ['mysql', 'mariadb'], true) && str_ends_with($path, '.sql')) {
                $process = new Process([
                    config('database.backup.mysql_binary', 'mysql'),
                    '--host='.(string) $config['host'], '--port='.(string) $config['port'],
                    '--user='.(string) $config['username'], (string) $config['database'],
                ], null, ['MYSQL_PWD' => (string) ($config['password'] ?? '')]);
                $process->setTimeout(600);
                $process->setInput(fopen($path, 'rb'));
                $process->run();
                if (! $process->isSuccessful()) {
                    throw new \RuntimeException('mysql restore failed: '.trim($process->getErrorOutput()));
                }
            } else {
                $this->error("Backup extension does not match supported connection [{$connection}].");

                return self::FAILURE;
            }
            $this->info('Database backup restored successfully.');

            return self::SUCCESS;
        } catch (Throwable $error) {
            report($error);
            $this->error('Database restore failed: '.$error->getMessage());

            return self::FAILURE;
        }
    }
}
