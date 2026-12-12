<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;

class DatabaseBackupService
{
    public function directory(): string
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /**
     * Create a database backup file and return metadata.
     *
     * @return array{filename: string, path: string, size: int, created_at: string}
     */
    public function createBackup(): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $timestamp = now()->format('Y-m-d-His');
        $dir = $this->directory();

        if ($driver === 'sqlite') {
            $dbPath = (string) $connection->getDatabaseName();
            if ($dbPath !== ':memory:' && File::exists($dbPath)) {
                $filename = "dairyfarm-backup-{$timestamp}.sqlite";
                $targetPath = $dir.DIRECTORY_SEPARATOR.$filename;
                File::copy($dbPath, $targetPath);

                return $this->fileMeta($targetPath);
            }
        }

        $filename = "dairyfarm-backup-{$timestamp}.sql";
        $targetPath = $dir.DIRECTORY_SEPARATOR.$filename;
        $this->writeSqlDump($connection, $targetPath);

        return $this->fileMeta($targetPath);
    }

    /**
     * List existing backups sorted newest first.
     *
     * @return Collection<int, array{filename: string, path: string, size: int, created_at: string}>
     */
    public function listBackups(): Collection
    {
        $files = File::files($this->directory());

        return collect($files)
            ->map(fn ($file): array => $this->fileMeta($file->getPathname()))
            ->sortByDesc('created_at')
            ->values();
    }

    public function resolveBackupPath(string $filename): ?string
    {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName !== $filename) {
            return null;
        }

        $path = $this->directory().DIRECTORY_SEPARATOR.$safeName;

        return File::exists($path) ? $path : null;
    }

    public function deleteBackup(string $filename): bool
    {
        $path = $this->resolveBackupPath($filename);
        if ($path === null) {
            return false;
        }

        return File::delete($path);
    }

    public function pruneBackups(int $keep = 10): int
    {
        $backups = $this->listBackups();
        if ($backups->count() <= $keep) {
            return 0;
        }

        $deleted = 0;
        foreach ($backups->slice($keep) as $old) {
            if ($this->deleteBackup($old['filename'])) {
                $deleted++;
            }
        }

        return $deleted;
    }

    private function writeSqlDump(Connection $connection, string $targetPath): void
    {
        $pdo = $connection->getPdo();
        $driver = $connection->getDriverName();
        $handle = fopen($targetPath, 'w');

        if ($handle === false) {
            throw new \RuntimeException("Unable to open backup file [{$targetPath}] for writing.");
        }

        try {
            fwrite($handle, "-- Dairy Farm Database Backup\n");
            fwrite($handle, '-- Generated: '.now()->toDateTimeString()."\n\n");

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");
                $tables = $connection->select('SHOW TABLES');
                foreach ($tables as $row) {
                    $table = (string) array_values((array) $row)[0];
                    $createRow = (array) $connection->selectOne("SHOW CREATE TABLE `{$table}`");
                    $createSql = (string) ($createRow['Create Table'] ?? array_values($createRow)[1] ?? '');

                    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");
                    $this->dumpTableRows($pdo, $handle, $table, '`');
                }
                fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            } else {
                $tables = $connection->select("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
                foreach ($tables as $row) {
                    $table = (string) $row->name;
                    $createSql = (string) $row->sql;
                    fwrite($handle, "DROP TABLE IF EXISTS \"{$table}\";\n{$createSql};\n\n");
                    $this->dumpTableRows($pdo, $handle, $table, '"');
                }
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function dumpTableRows(PDO $pdo, $handle, string $table, string $quote): void
    {
        $quotedTable = $quote.$table.$quote;
        $statement = $pdo->query("SELECT * FROM {$quotedTable}");
        if ($statement === false) {
            return;
        }

        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $columns = implode(', ', array_map(fn (string $col): string => $quote.$col.$quote, array_keys($row)));
            $values = implode(', ', array_map(function (mixed $value) use ($pdo): string {
                if ($value === null) {
                    return 'NULL';
                }

                if (is_int($value) || is_float($value)) {
                    return (string) $value;
                }

                return $pdo->quote((string) $value);
            }, array_values($row)));

            fwrite($handle, "INSERT INTO {$quotedTable} ({$columns}) VALUES ({$values});\n");
        }

        fwrite($handle, "\n");
    }

    /**
     * @return array{filename: string, path: string, size: int, created_at: string}
     */
    private function fileMeta(string $path): array
    {
        return [
            'filename' => basename($path),
            'path' => $path,
            'size' => (int) File::size($path),
            'created_at' => date('Y-m-d H:i:s', File::lastModified($path)),
        ];
    }
}
