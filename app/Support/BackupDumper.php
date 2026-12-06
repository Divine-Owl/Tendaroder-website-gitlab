<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use Symfony\Component\Process\Exception\RuntimeException;

/**
 * A dependency-free database dumper, producing a plain-SQL backup of every
 * base table (concept/pages/web-manager.md:153).
 *
 * The dump is a single `.sql` file on the `local` disk: `SET NAMES utf8mb4`,
 * `SET FOREIGN_KEY_CHECKS=0`, one `DROP + CREATE + INSERT` block per table,
 * then `SET FOREIGN_KEY_CHECKS=1`.  Values are escaped with `$pdo->quote()`
 * for strings and passed bare for integers; null is the literal `NULL`.
 *
 * The file is the valuable artefact — a failed write deletes the partial
 * file before rethrowing, so a later run starts clean.
 */
class BackupDumper
{
    /**
     * Dump every base table of the application's database.
     *
     * @return array{berkas: string, ukuran: int, tabel: int}
     */
    public function run(): array
    {
        $pdo = DB::connection()->getPdo();

        $tables = $this->tableNames($pdo);
        $timestamp = now()->format('Y-m-d-His');
        $filename = "backups/{$timestamp}.sql";
        $disk = Storage::disk('local');

        $disk->makeDirectory('backups');

        $path = $disk->path($filename);

        $handle = @fopen($path, 'w');

        if ($handle === false) {
            throw new RuntimeException("Cannot open {$path} for writing.");
        }

        try {
            $this->writeHeader($handle, $timestamp, count($tables));

            foreach ($tables as $table) {
                $this->writeTable($handle, $pdo, $table);
            }

            fwrite($handle, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        } catch (\Throwable $e) {
            fclose($handle);
            $disk->delete($filename);

            throw $e;
        }

        if (! fclose($handle)) {
            $disk->delete($filename);

            throw new RuntimeException('Failed to close the backup file.');
        }

        return [
            'berkas' => $filename,
            'ukuran' => $disk->size($filename),
            'tabel' => count($tables),
        ];
    }

    /**
     * The ordered list of every base table in the current database.
     *
     * @return list<string>
     */
    private function tableNames(PDO $pdo): array
    {
        $stmt = $pdo->query(
            "SELECT TABLE_NAME
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_TYPE = 'BASE TABLE'
             ORDER BY TABLE_NAME"
        );

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * The file header: character set, FK disabling and a descriptive comment.
     */
    private function writeHeader($handle, string $timestamp, int $tableCount): void
    {
        fwrite($handle, "SET NAMES utf8mb4;\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "\n--\n");
        fwrite($handle, "-- Backup: {$timestamp}\n");
        fwrite($handle, '-- Application: '.config('app.name')."\n");
        fwrite($handle, "-- Tables: {$tableCount}\n");
        fwrite($handle, "--\n\n");
    }

    /**
     * DROP IF EXISTS + CREATE TABLE + INSERT statements for one table.
     */
    private function writeTable($handle, PDO $pdo, string $table): void
    {
        // The CREATE statement.
        $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
        $createSql = $createStmt['Create Table'] ?? $createStmt['Create View'] ?? '';

        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
        fwrite($handle, $createSql.";\n\n");

        // The column names for the INSERT.
        $colsStmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
        $columns = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
        $columnsList = '`'.implode('`, `', $columns).'`';

        // The rows, 100 at a time.
        $offset = 0;
        $limit = 100;

        while (true) {
            $rows = $pdo->query(
                "SELECT * FROM `{$table}` LIMIT {$limit} OFFSET {$offset}"
            )->fetchAll(PDO::FETCH_ASSOC);

            if ($rows === []) {
                break;
            }

            $this->writeInsertBlock($handle, $pdo, $table, $columnsList, $rows);

            $offset += $limit;

            if (count($rows) < $limit) {
                break;
            }
        }

        fwrite($handle, "\n");
    }

    /**
     * Write one INSERT statement for up to 100 rows of one table.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function writeInsertBlock(
        $handle,
        PDO $pdo,
        string $table,
        string $columnsList,
        array $rows,
    ): void {
        if ($rows === []) {
            return;
        }

        $values = [];

        foreach ($rows as $row) {
            $rowValues = [];

            foreach ($row as $value) {
                if ($value === null) {
                    $rowValues[] = 'NULL';
                } elseif (is_int($value) || is_float($value)) {
                    $rowValues[] = (string) $value;
                } else {
                    $rowValues[] = $pdo->quote((string) $value);
                }
            }

            $values[] = '('.implode(', ', $rowValues).')';
        }

        $batch = implode(",\n  ", $values);

        fwrite($handle, "INSERT INTO `{$table}` ({$columnsList}) VALUES\n");
        fwrite($handle, "  {$batch};\n");
    }
}
