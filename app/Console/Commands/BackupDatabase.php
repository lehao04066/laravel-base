<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'database:backup';

    protected $description = 'Create a private database backup file';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");
        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory, 0700, true);
        $stamp = now()->format('Ymd_His').'_'.bin2hex(random_bytes(3));

        try {
            if ($connection === 'sqlite') {
                $source = $config['database'] ?? null;
                if (! is_string($source) || ! is_file($source)) {
                    $this->error('SQLite database file was not found.');

                    return self::FAILURE;
                }
                $target = $directory.DIRECTORY_SEPARATOR."database_{$stamp}.sqlite";
                $pdo = app('db')->connection($connection)->getPdo();
                $pdo->exec('VACUUM INTO '.$pdo->quote($target));
            } elseif (in_array($connection, ['mysql', 'mariadb'], true)) {
                $target = $directory.DIRECTORY_SEPARATOR."database_{$stamp}.sql";
                $temporary = $target.'.partial';
                $handle = fopen($temporary, 'wb');
                if (! is_resource($handle)) {
                    throw new \RuntimeException('Could not create the backup output file.');
                }
                $process = new Process([
                    config('database.backup.mysql_dump_binary', 'mysqldump'),
                    '--single-transaction', '--quick', '--skip-lock-tables',
                    '--host='.(string) $config['host'], '--port='.(string) $config['port'],
                    '--user='.(string) $config['username'], (string) $config['database'],
                ], null, ['MYSQL_PWD' => (string) ($config['password'] ?? '')]);
                $process->setTimeout(300);
                $process->run(static function (string $type, string $buffer) use ($handle): void {
                    if ($type === Process::OUT) {
                        fwrite($handle, $buffer);
                    }
                });
                fclose($handle);
                if (! $process->isSuccessful()) {
                    @unlink($temporary);
                    throw new \RuntimeException('mysqldump failed: '.trim($process->getErrorOutput()));
                }
                if (! rename($temporary, $target)) {
                    @unlink($temporary);
                    throw new \RuntimeException('Could not finalize the database backup file.');
                }
            } else {
                $this->error("Database connection [{$connection}] is not supported by this backup command.");

                return self::FAILURE;
            }

            @chmod($target, 0600);
            $this->info('Database backup created: '.$target);

            return self::SUCCESS;
        } catch (Throwable $error) {
            report($error);
            $this->error('Database backup failed: '.$error->getMessage());

            return self::FAILURE;
        }
    }
}
