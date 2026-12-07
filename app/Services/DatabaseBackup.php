<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Pure-PHP MySQL backup (works on shared hosting without mysqldump).
 * Writes a gzipped .sql file (structure + data) to storage/app/backups, which is NOT web-accessible.
 * Restore by importing the file in phpMyAdmin, or: gunzip < file.sql.gz | mysql -u user -p database
 */
class DatabaseBackup
{
    public const KEEP = 15; // newest backups kept; older ones are pruned

    public static function dir(): string
    {
        return storage_path('app/backups');
    }

    /** Create a backup and return its file name. */
    public function create(string $reason = 'manual'): string
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql' && $connection->getDriverName() !== 'mariadb') {
            throw new RuntimeException('Backups are only supported for MySQL / MariaDB.');
        }

        File::ensureDirectoryExists(self::dir());
        $name = 'backup-'.now()->format('Y-m-d_His').'-'.preg_replace('/[^a-z0-9-]/', '', strtolower($reason)).'.sql.gz';
        $path = self::dir().DIRECTORY_SEPARATOR.$name;
        $gz = gzopen($path, 'wb6');
        if (! $gz) {
            throw new RuntimeException('Cannot write backup file to '.self::dir());
        }

        try {
            $pdo = $connection->getPdo();
            $db = $connection->getDatabaseName();
            gzwrite($gz, "-- Terra Brokerage database backup\n-- Database: {$db}\n-- Created: ".now()->toDateTimeString()." ({$reason})\n\n");
            gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tables = collect(DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'))->map(fn ($row) => array_values((array) $row)[0]);
            foreach ($tables as $table) {
                $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
                gzwrite($gz, "DROP TABLE IF EXISTS `{$table}`;\n".array_values($create)[1].";\n\n");

                $columns = null;
                $batch = [];
                foreach (DB::table($table)->cursor() as $row) {
                    $row = (array) $row;
                    $columns ??= '`'.implode('`, `', array_keys($row)).'`';
                    $batch[] = '('.implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)).')';
                    if (count($batch) === 200) {
                        gzwrite($gz, "INSERT INTO `{$table}` ({$columns}) VALUES\n".implode(",\n", $batch).";\n");
                        $batch = [];
                    }
                }
                if ($batch) {
                    gzwrite($gz, "INSERT INTO `{$table}` ({$columns}) VALUES\n".implode(",\n", $batch).";\n");
                }
                gzwrite($gz, "\n");
            }
            gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        } catch (\Throwable $e) {
            gzclose($gz);
            File::delete($path); // never leave a half-written backup that looks valid

            throw $e;
        }

        gzclose($gz);
        $this->prune();

        return $name;
    }

    /** Backups, newest first: [['name', 'size', 'date']]. */
    public function list(): array
    {
        if (! is_dir(self::dir())) {
            return [];
        }

        return collect(File::files(self::dir()))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.sql.gz'))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->map(fn ($f) => ['name' => $f->getFilename(), 'size' => $f->getSize(), 'date' => \Carbon\Carbon::createFromTimestamp($f->getMTime())])
            ->values()->all();
    }

    /** Absolute path of a backup, or null if the name is invalid / missing (blocks path traversal). */
    public function path(string $name): ?string
    {
        if (! preg_match('/^backup-[\w-]+\.sql\.gz$/', $name)) {
            return null;
        }
        $path = self::dir().DIRECTORY_SEPARATOR.$name;

        return is_file($path) ? $path : null;
    }

    private function prune(): void
    {
        foreach (array_slice($this->list(), self::KEEP) as $old) {
            File::delete(self::dir().DIRECTORY_SEPARATOR.$old['name']);
        }
    }
}
