<?php

declare(strict_types=1);

namespace Tpv20\Setup;

use PDO;
use RuntimeException;
use Throwable;

final class MigrationRunner
{
    public function __construct(private PDO $pdo, private string $directory)
    {
    }

    public function ensureTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations ('
            . 'version VARCHAR(190) NOT NULL PRIMARY KEY,'
            . 'checksum CHAR(64) NOT NULL,'
            . 'executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    public function status(): array
    {
        $this->ensureTable();
        $applied = $this->pdo->query('SELECT version, checksum, executed_at FROM schema_migrations')
            ->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        $status = [];

        foreach ($this->files() as $version => $path) {
            $checksum = hash_file('sha256', $path);
            $record = $applied[$version] ?? null;
            $status[] = [
                'version' => $version,
                'path' => $path,
                'state' => $record === null ? 'pending' :
                    (hash_equals($record['checksum'], $checksum) ? 'applied' : 'modified'),
                'executed_at' => $record['executed_at'] ?? null,
            ];
        }

        return $status;
    }

    public function migrate(?callable $progress = null): int
    {
        $this->ensureTable();
        $lockStatement = $this->pdo->query("SELECT GET_LOCK('tpv20_schema_migrations', 10)");
        $lockAcquired = (int) $lockStatement->fetchColumn() === 1;
        $lockStatement->closeCursor();
        if (!$lockAcquired) {
            throw new RuntimeException('Otra migración se está ejecutando');
        }

        $count = 0;
        try {
            foreach ($this->status() as $migration) {
                if ($migration['state'] === 'modified') {
                    throw new RuntimeException('La migración aplicada fue modificada: ' . $migration['version']);
                }
                if ($migration['state'] === 'applied') {
                    continue;
                }

                $this->pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_general_ci');
                (new SqlImporter($this->pdo))->import($migration['path']);
                $statement = $this->pdo->prepare(
                    'INSERT INTO schema_migrations (version, checksum) VALUES (:version, :checksum)'
                );
                $statement->execute([
                    ':version' => $migration['version'],
                    ':checksum' => hash_file('sha256', $migration['path']),
                ]);
                $count++;
                if ($progress !== null) {
                    $progress($migration['version']);
                }
            }
        } catch (Throwable $exception) {
            throw $exception;
        } finally {
            $releaseStatement = $this->pdo->query("SELECT RELEASE_LOCK('tpv20_schema_migrations')");
            $releaseStatement->fetchColumn();
            $releaseStatement->closeCursor();
        }

        return $count;
    }

    private function files(): array
    {
        $files = glob(rtrim($this->directory, '/') . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        $result = [];
        foreach ($files as $path) {
            $result[basename($path)] = $path;
        }
        return $result;
    }
}
