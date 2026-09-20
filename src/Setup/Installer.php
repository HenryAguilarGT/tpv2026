<?php

declare(strict_types=1);

namespace Tpv20\Setup;

use PDO;
use RuntimeException;

final class Installer
{
    public function __construct(private string $root)
    {
    }

    public function install(
        array $config,
        string $adminUser,
        string $adminPassword,
        string $configPath,
        bool $allowExisting = false,
        ?callable $progress = null
    ): array {
        Bootstrap::validateDatabaseName($config['name']);
        $this->validateAdmin($adminUser, $adminPassword);
        $server = Bootstrap::pdo($config, false);
        $database = '`' . $config['name'] . '`';
        $server->exec("CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $pdo = Bootstrap::pdo($config);

        $tableCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $pdo->quote($config['name'])
        )->fetchColumn();
        if ($tableCount > 0 && !$allowExisting) {
            throw new RuntimeException('La base seleccionada no está vacía. Use otra base o el flujo de actualización.');
        }

        $statements = 0;
        if ($tableCount === 0) {
            $progress && $progress('schema', 'Importando esquema base');
            $statements = (new SqlImporter($pdo))->import($this->root . '/mayotu19_collishop -2.sql');
            $pdo = Bootstrap::pdo($config);
        }

        $progress && $progress('migrations', 'Aplicando migraciones');
        $runner = new MigrationRunner($pdo, $this->root . '/database/updates');
        $migrations = $runner->migrate();

        $statement = $pdo->prepare(
            'UPDATE usuario SET usuario = :usuario, contrasena = :password, tipo_usuario = 1, estado = 1 WHERE idusuario = 1'
        );
        $statement->execute([':usuario' => $adminUser, ':password' => $adminPassword]);
        if ($statement->rowCount() === 0 && !(bool) $pdo->query('SELECT EXISTS(SELECT 1 FROM usuario WHERE idusuario = 1)')->fetchColumn()) {
            throw new RuntimeException('El esquema no contiene el usuario administrador inicial.');
        }

        Bootstrap::writeEnv($configPath, $config);
        $progress && $progress('complete', 'Instalación completada');

        return ['statements' => $statements, 'migrations' => $migrations, 'database' => $config['name']];
    }

    private function validateAdmin(string $user, string $password): void
    {
        if (!preg_match('/^[A-Za-z0-9_.-]{3,8}$/', $user)) {
            throw new RuntimeException('El usuario administrador debe tener entre 3 y 8 caracteres válidos.');
        }
        if (strlen($password) < 8 || strlen($password) > 12) {
            throw new RuntimeException('La contraseña administradora debe tener entre 8 y 12 caracteres.');
        }
    }
}
