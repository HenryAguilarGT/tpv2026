<?php

declare(strict_types=1);

use Tpv20\Setup\Installer;

session_start();
set_time_limit(300);

define('TPV_INSTALL_ROOT', dirname(__DIR__));
require_once TPV_INSTALL_ROOT . '/src/Setup/Bootstrap.php';
require_once TPV_INSTALL_ROOT . '/src/Setup/SqlImporter.php';
require_once TPV_INSTALL_ROOT . '/src/Setup/MigrationRunner.php';
require_once TPV_INSTALL_ROOT . '/src/Setup/Installer.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$lockPath = TPV_INSTALL_ROOT . '/config/installed.lock.php';
$isLocked = is_file($lockPath);
$errors = [];
$success = null;
$values = [
    'host' => 'localhost', 'port' => '3306', 'database' => 'tpv20',
    'db_user' => 'root', 'timezone' => 'America/Guatemala', 'admin_user' => 'admin',
];
$requirements = [
    'PHP 8.0 o posterior' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'Extensión PDO MySQL' => extension_loaded('pdo_mysql'),
    'Extensión mbstring' => extension_loaded('mbstring'),
    'Extensión DOM/XML' => extension_loaded('dom'),
    'Directorio config escribible' => is_writable(TPV_INSTALL_ROOT . '/config'),
    'Esquema base disponible' => is_readable(TPV_INSTALL_ROOT . '/mayotu19_collishop -2.sql'),
];
$requirementsOk = !in_array(false, $requirements, true);

if (empty($_SESSION['installer_csrf'])) {
    $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLocked) {
    foreach (array_keys($values) as $key) {
        $values[$key] = trim((string) ($_POST[$key] ?? $values[$key]));
    }

    if (!hash_equals($_SESSION['installer_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'La sesión del instalador expiró. Recargue la página.';
    }
    if (!$requirementsOk) {
        $errors[] = 'El servidor no cumple todos los requisitos.';
    }
    $adminPassword = (string) ($_POST['admin_password'] ?? '');
    if (!hash_equals($adminPassword, (string) ($_POST['admin_password_confirm'] ?? ''))) {
        $errors[] = 'Las contraseñas del administrador no coinciden.';
    }

    if ($errors === []) {
        $config = [
            'host' => $values['host'], 'port' => $values['port'], 'name' => $values['database'],
            'user' => $values['db_user'], 'pass' => (string) ($_POST['db_password'] ?? ''),
            'timezone' => $values['timezone'],
        ];
        try {
            $result = (new Installer(TPV_INSTALL_ROOT))->install(
                $config,
                $values['admin_user'],
                $adminPassword,
                TPV_INSTALL_ROOT . '/config/database.local.php'
            );
            $lockData = "<?php\n\nreturn ['installed_at' => " . var_export(date(DATE_ATOM), true) . "];\n";
            if (file_put_contents($lockPath, $lockData, LOCK_EX) === false) {
                throw new RuntimeException('La instalación terminó, pero no se pudo crear el bloqueo del instalador.');
            }
            $success = $result;
            $isLocked = true;
            unset($_SESSION['installer_csrf']);
        } catch (Throwable $exception) {
            error_log('Web installer failed: ' . $exception->getMessage());
            $safeMessages = [
                'La base seleccionada no está vacía. Use otra base o el flujo de actualización.',
                'El usuario administrador debe tener entre 3 y 8 caracteres válidos.',
                'La contraseña administradora debe tener entre 8 y 12 caracteres.',
                'El nombre de la base sólo puede contener letras, números y guion bajo',
            ];
            $errors[] = in_array($exception->getMessage(), $safeMessages, true)
                ? $exception->getMessage()
                : 'No se pudo completar la instalación. Revise la conexión y el registro del servidor.';
        }
    }
}

function installerHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalar HBS TPV</title>
    <link rel="stylesheet" href="assets/install.css">
</head>
<body>
<main class="installer-shell">
    <header class="hero">
        <div class="brand"><img src="../web/assets/images/logo_easypos.png" alt="HBS"></div>
        <div>
            <p class="eyebrow">ASISTENTE DE CONFIGURACIÓN</p>
            <h1>Instalar HBS TPV</h1>
            <p>Prepare la base de datos y el acceso administrativo en una sola operación.</p>
        </div>
    </header>

    <?php if ($success !== null): ?>
        <section class="card result success">
            <span class="result-icon">✓</span>
            <h2>Instalación completada</h2>
            <p>La base <strong><?= installerHtml($success['database']) ?></strong> quedó configurada con
                <?= (int) $success['migrations'] ?> migraciones.</p>
            <a class="button" href="../">Ir al inicio de sesión</a>
        </section>
    <?php elseif ($isLocked): ?>
        <section class="card result locked">
            <span class="result-icon">🔒</span>
            <h2>El sistema ya está instalado</h2>
            <p>El asistente está bloqueado para proteger la configuración y los datos existentes.</p>
            <a class="button" href="../">Ir al sistema</a>
        </section>
    <?php else: ?>
        <section class="card requirements">
            <div class="section-heading">
                <div><span class="step">01</span><h2>Requisitos del servidor</h2></div>
                <span class="status <?= $requirementsOk ? 'ok' : 'bad' ?>"><?= $requirementsOk ? 'Listo' : 'Revisar' ?></span>
            </div>
            <div class="checks">
                <?php foreach ($requirements as $label => $passed): ?>
                    <div class="check <?= $passed ? 'passed' : 'failed' ?>">
                        <span><?= $passed ? '✓' : '×' ?></span><?= installerHtml($label) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($errors !== []): ?>
            <div class="alert" role="alert">
                <?php foreach ($errors as $error): ?><p><?= installerHtml($error) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="installer-form" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= installerHtml($_SESSION['installer_csrf']) ?>">
            <section class="card">
                <div class="section-heading"><div><span class="step">02</span><h2>Base de datos</h2></div></div>
                <p class="hint">La base debe estar vacía. El asistente no sobrescribe instalaciones existentes.</p>
                <div class="grid">
                    <label>Servidor<input name="host" required value="<?= installerHtml($values['host']) ?>"></label>
                    <label>Puerto<input name="port" required inputmode="numeric" value="<?= installerHtml($values['port']) ?>"></label>
                    <label class="wide">Nombre de la base<input name="database" required pattern="[A-Za-z0-9_]+" value="<?= installerHtml($values['database']) ?>"></label>
                    <label>Usuario MySQL<input name="db_user" required value="<?= installerHtml($values['db_user']) ?>"></label>
                    <label>Contraseña MySQL<input name="db_password" type="password" autocomplete="new-password"></label>
                </div>
            </section>

            <section class="card">
                <div class="section-heading"><div><span class="step">03</span><h2>Administrador y región</h2></div></div>
                <div class="grid">
                    <label>Usuario administrador<input name="admin_user" required minlength="3" maxlength="8" value="<?= installerHtml($values['admin_user']) ?>"></label>
                    <label>Zona horaria<input name="timezone" required value="<?= installerHtml($values['timezone']) ?>"></label>
                    <label>Contraseña<input name="admin_password" type="password" required minlength="8" maxlength="12" autocomplete="new-password"></label>
                    <label>Confirmar contraseña<input name="admin_password_confirm" type="password" required minlength="8" maxlength="12" autocomplete="new-password"></label>
                </div>
            </section>

            <div class="submit-bar">
                <p>Al continuar se importará el esquema y se aplicarán todas las migraciones.</p>
                <button class="button" type="submit" <?= $requirementsOk ? '' : 'disabled' ?>>Instalar sistema</button>
            </div>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
