<?php

declare(strict_types=1);

namespace Finishing\Core\Backup;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * A MySQL dump written in PHP, because `mysqldump` cannot be started on this
 * host (ADR 23).
 *
 * One statement to a line, so it can be read back without parsing SQL, and
 * the `mysql` client can read it too.
 */
final class DatabaseDump
{
    private const int ROWS_PER_INSERT = 200;

    /** Writes the default database to a gzipped file. Returns the number of tables. */
    public function write(string $path): int
    {
        // Its own connection: rows are streamed instead of loaded, and while
        // one is streaming the application's connection has to stay usable.
        $pdo = $this->connect((string) config('database.default'), buffered: false);
        $out = gzopen($path, 'wb6');

        if ($out === false) {
            throw new RuntimeException('Could not write the database dump.');
        }

        // One moment in time for every table, without locking any of them.
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

        gzwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET TIME_ZONE='+00:00';\n");
        $pdo->exec("SET TIME_ZONE='+00:00'");

        $tables = $this->column($pdo, "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        /** @var list<string> $structureOnly */
        $structureOnly = config('backup.structure_only');

        foreach ($tables as $table) {
            $name = $this->name($table);
            $create = $this->column($pdo, "SHOW CREATE TABLE {$name}", 1)[0] ?? '';
            gzwrite($out, "DROP TABLE IF EXISTS {$name};\n".str_replace("\n", ' ', $create).";\n");

            if (! in_array($table, $structureOnly, true)) {
                $this->rows($pdo, $name, $out);
            }
        }

        gzwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($out);
        $pdo->exec('COMMIT');

        return count($tables);
    }

    /** Runs a dump against a connection. Returns the number of statements. */
    public function read(string $path, string $connection): int
    {
        $pdo = $this->connect($connection, buffered: true);
        $in = gzopen($path, 'rb');

        if ($in === false) {
            throw new RuntimeException('Could not open the database dump.');
        }

        $count = 0;

        while (($line = gzgets($in)) !== false) {
            $statement = rtrim($line, ";\r\n");

            if ($statement !== '') {
                $pdo->exec($statement);
                $count++;
            }
        }

        gzclose($in);

        return $count;
    }

    /**
     * @param  resource  $out
     */
    private function rows(PDO $pdo, string $name, $out): void
    {
        $query = $pdo->query("SELECT * FROM {$name}");

        if ($query === false) {
            throw new RuntimeException("Could not read {$name}.");
        }

        $batch = [];

        while (is_array($row = $query->fetch(PDO::FETCH_NUM))) {
            $batch[] = '('.implode(',', array_map(
                static fn (mixed $value): string => match (true) {
                    $value === null => 'NULL',
                    is_int($value), is_float($value) => (string) $value,
                    default => (string) $pdo->quote((string) $value),
                },
                $row,
            )).')';

            if (count($batch) === self::ROWS_PER_INSERT) {
                gzwrite($out, "INSERT INTO {$name} VALUES ".implode(',', $batch).";\n");
                $batch = [];
            }
        }

        if ($batch !== []) {
            gzwrite($out, "INSERT INTO {$name} VALUES ".implode(',', $batch).";\n");
        }

        $query->closeCursor();
    }

    /**
     * @return list<string>
     */
    private function column(PDO $pdo, string $sql, int $index = 0): array
    {
        $query = $pdo->query($sql);

        if ($query === false) {
            throw new RuntimeException('Could not read the database structure.');
        }

        return array_values(array_map(
            static fn (mixed $value): string => (string) $value,
            $query->fetchAll(PDO::FETCH_COLUMN, $index),
        ));
    }

    private function name(string $table): string
    {
        return '`'.str_replace('`', '``', $table).'`';
    }

    private function connect(string $connection, bool $buffered): PDO
    {
        $name = 'backup_'.($buffered ? 'read' : 'write');
        /** @var array<string, mixed> $config */
        $config = config("database.connections.{$connection}");
        config(["database.connections.{$name}" => $config]);

        DB::purge($name);
        $pdo = DB::connection($name)->getPdo();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);

        return $pdo;
    }
}
