<?php

declare(strict_types=1);

namespace Tpv20\Setup;

use PDO;
use PDOException;
use RuntimeException;

final class SqlImporter
{
    public function __construct(private PDO $pdo)
    {
    }

    public function import(string $path, ?callable $progress = null): int
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("No se pudo abrir el archivo SQL: $path");
        }

        $delimiter = ';';
        $buffer = '';
        $executed = 0;

        try {
            while (($line = fgets($handle)) !== false) {
                $trimmedLine = ltrim($line);
                if (str_starts_with($trimmedLine, '--') || str_starts_with($trimmedLine, '#')) {
                    continue;
                }
                if (preg_match('/^\s*DELIMITER\s+(.+)\s*$/i', $line, $match)) {
                    $delimiter = trim($match[1]);
                    continue;
                }

                $line = preg_replace('/SET\s+NAMES\s+utf8mb4(?!\s+COLLATE)/i',
                    'SET NAMES utf8mb4 COLLATE utf8mb4_general_ci', $line);
                $line = preg_replace('/DEFAULT\s+CHARSET=utf8mb4(?!\s+COLLATE)/i',
                    'DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci', $line);
                $buffer .= preg_replace('/\sDEFINER\s*=\s*`[^`]+`@`[^`]+`/i', '', $line);
                if (!$this->endsWithDelimiter($buffer, $delimiter)) {
                    continue;
                }

                $statement = trim(substr(rtrim($buffer), 0, -strlen($delimiter)));
                $buffer = '';
                if ($statement === '') {
                    continue;
                }

                try {
                    $this->execute($statement);
                } catch (PDOException $exception) {
                    $preview = preg_replace('/\s+/', ' ', substr($statement, 0, 180));
                    throw new RuntimeException(
                        'Falló la sentencia SQL ' . ($executed + 1) . ': ' . $preview,
                        0,
                        $exception
                    );
                }
                $executed++;
                if ($progress !== null) {
                    $progress($executed);
                }
            }

            if (trim($buffer) !== '') {
                $this->execute($buffer);
                $executed++;
            }
        } finally {
            fclose($handle);
        }

        return $executed;
    }

    private function endsWithDelimiter(string $sql, string $delimiter): bool
    {
        return str_ends_with(rtrim($sql), $delimiter);
    }

    private function execute(string $sql): void
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute();
        while ($statement->nextRowset()) {
            // Drain result sets produced by legacy routines and MySQL directives.
        }
        $statement->closeCursor();
    }
}
