<?php
/**
 * install.php — one-shot web installer for shared hosting (no shell).
 *
 * Flow: open https://your-domain.com/install.php once; fill/confirm the
 * database details; the script creates the database if allowed, imports
 * the bundled plain-SQL dump, writes the DB_* values back into .env,
 * writes storage/framework/installed.lock, and removes itself.
 * Re-run is hard-blocked on both GET and POST once installed.
 */

declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

$ROOT = __DIR__;
$ENV_FILE = $ROOT . '/.env';
$SQL_FILE = $ROOT . '/database/dumps/install.sql';
$LOCK = $ROOT . '/storage/framework/installed.lock';

function envRead(string $file): array {
    $env = [];
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v);
    }
    return $env;
}

function envWrite(string $file, array $env): void {
    $out = '';
    if (is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
            $line = rtrim($line);
            if ($line === '' || str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                $out .= $line . "\n";
                continue;
            }
            [$k] = explode('=', $line, 2);
            $k = trim($k);
            $out .= isset($env[$k]) ? $k . '=' . $env[$k] . "\n" : $line . "\n";
            unset($env[$k]);
        }
    }
    foreach ($env as $k => $v) $out .= $k . '=' . $v . "\n";
    file_put_contents($file, $out);
}

$env = is_file($ENV_FILE) ? envRead($ENV_FILE) : [];
$installed = is_file($LOCK);
$requiredInstallToken = trim((string) ($env['INSTALL_TOKEN'] ?? ''));
$alreadyConfiguredWithoutToken = ($requiredInstallToken === '' && !empty($env['APP_KEY']));
$blocked = $installed || $alreadyConfiguredWithoutToken;
$errors = [];
$selfDeleteWarning = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($blocked) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo $installed
            ? 'Installer is locked (already installed). Delete this file from the server.'
            : 'Installer refused: APP_KEY is already configured without an explicit INSTALL_TOKEN in .env.';
        exit;
    }

    if ($requiredInstallToken !== '') {
        $submittedInstallToken = (string) ($_POST['install_token'] ?? '');
        if (!hash_equals($requiredInstallToken, $submittedInstallToken)) {
            $errors[] = 'Invalid install token.';
        }
    }

    $host = trim((string) ($_POST['db_host'] ?? ($env['DB_HOST'] ?? '127.0.0.1')));
    $port = trim((string) ($_POST['db_port'] ?? ($env['DB_PORT'] ?? '3306')));
    $name = trim((string) ($_POST['db_database'] ?? ($env['DB_DATABASE'] ?? '')));
    $user = trim((string) ($_POST['db_username'] ?? ($env['DB_USERNAME'] ?? '')));
    $postedPass = (string) ($_POST['db_password'] ?? '');
    $pass = $postedPass !== '' ? $postedPass : (string) ($env['DB_PASSWORD'] ?? '');

    if ($name === '' || $user === '') {
        $errors[] = 'Database name and username are required.';
    }

    $pdo = null;
    if (!$errors) {
        try {
            $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 10,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', $name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `" . str_replace('`', '', $name) . "`");
        } catch (Throwable $e) {
            $errors[] = 'Connection failed: ' . $e->getMessage();
        }
    }

    if (!$errors && is_file($SQL_FILE)) {
        try {
            $sql = file_get_contents($SQL_FILE);
            if ($sql === false || trim($sql) === '') {
                $errors[] = 'The SQL dump appears empty.';
            } else {
                $pdo->exec($sql);
            }
        } catch (Throwable $e) {
            $errors[] = 'Import failed: ' . $e->getMessage();
        }
    } elseif (!$errors) {
        $errors[] = 'Bundled SQL dump not found at database/dumps/install.sql';
    }

    if (!$errors) {
        $env['DB_HOST'] = $host;
        $env['DB_PORT'] = $port;
        $env['DB_DATABASE'] = $name;
        $env['DB_USERNAME'] = $user;
        $env['DB_PASSWORD'] = $pass;
        $env['DB_CONNECTION'] = 'mysql';
        if (empty($env['APP_KEY'])) {
            $env['APP_KEY'] = 'base64:' . base64_encode(random_bytes(32));
        }
        if (isset($env['INSTALL_TOKEN'])) {
            $env['INSTALL_TOKEN'] = '';
        }
        envWrite($ENV_FILE, $env);
        @file_put_contents($LOCK, date('c'));
        if (@unlink(__FILE__)) {
            header('Location: ' . (($env['APP_URL'] ?? '') ?: '/'));
            exit;
        }
        $installed = true;
        $blocked = true;
        $selfDeleteWarning = true;
    }
}

$dbHost = $env['DB_HOST'] ?? '127.0.0.1';
$dbPort = $env['DB_PORT'] ?? '3306';
$dbName = $env['DB_DATABASE'] ?? '';
$dbUser = $env['DB_USERNAME'] ?? '';
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalasi Tenda Roder</title>
<style>
  body{font-family:system-ui,-apple-system,'Segoe UI',sans-serif;background:#EDE5D9;color:#4A443C;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}
  .card{background:#F4EEE3;border:1px solid #D5CAB8;border-radius:8px;max-width:520px;width:100%;padding:32px}
  h1{font-size:20px;margin:0 0 4px}
  p{color:#6A6155;font-size:14px;margin:0 0 20px}
  label{display:block;font-size:12px;text-transform:uppercase;letter-spacing:.06em;margin:14px 0 6px}
  input{width:100%;box-sizing:border-box;border:1px solid #D5CAB8;border-radius:4px;padding:10px 12px;font-size:14px}
  .err{background:#F9E4DC;border:1px solid #9E472A;color:#9E472A;border-radius:6px;padding:10px 12px;font-size:13px;margin-bottom:16px}
  .err ul{margin:4px 0 0;padding-left:18px}
  button{width:100%;margin-top:22px;background:#536973;color:#EDE5D9;border:0;border-radius:4px;padding:12px;font-size:15px;cursor:pointer}
  .ok{background:#E3EFE8;border:1px solid #1E3F30;color:#1E3F30;border-radius:6px;padding:12px;font-size:14px}
</style></head>
<body>
<div class="card">
  <h1>Instalasi website</h1>
  <p>Isi/konfirmasi detail database cPanel Anda sekali saja. Database akan dibuat dan diisi otomatis, lalu berkas ini terhapus.</p>

  <?php if (!empty($errors)): ?>
    <div class="err"><strong>Belum berhasil:</strong><ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <?php if ($selfDeleteWarning): ?>
    <div class="err"><strong>Peringatan keamanan:</strong> Website sudah terpasang, tetapi <code>install.php</code> tidak dapat terhapus otomatis. Hapus berkas <code>install.php</code> secara manual melalui cPanel File Manager sekarang juga.</div>
  <?php elseif ($installed): ?>
    <div class="ok">Website sudah terpasang dan terkunci. Hapus <code>install.php</code> dari server jika masih ada.</div>
  <?php elseif ($alreadyConfiguredWithoutToken): ?>
    <div class="err">Instalasi diblokir karena <code>APP_KEY</code> sudah terisi di <code>.env</code> tanpa <code>INSTALL_TOKEN</code>. Hapus <code>install.php</code> atau set <code>INSTALL_TOKEN</code> di <code>.env</code> untuk instalasi ulang.</div>
  <?php else: ?>
  <form method="post" autocomplete="off">
    <?php if ($requiredInstallToken !== ''): ?>
    <label for="install_token">Install Token</label>
    <input id="install_token" name="install_token" type="password" required value="">
    <?php endif; ?>
    <label for="db_host">Host</label>
    <input id="db_host" name="db_host" value="<?= htmlspecialchars($dbHost, ENT_QUOTES, 'UTF-8') ?>">
    <label for="db_port">Port</label>
    <input id="db_port" name="db_port" value="<?= htmlspecialchars($dbPort, ENT_QUOTES, 'UTF-8') ?>">
    <label for="db_database">Nama database</label>
    <input id="db_database" name="db_database" required value="<?= htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') ?>">
    <label for="db_username">Username database</label>
    <input id="db_username" name="db_username" required value="<?= htmlspecialchars($dbUser, ENT_QUOTES, 'UTF-8') ?>">
    <label for="db_password">Password database</label>
    <input id="db_password" name="db_password" type="password" value="" autocomplete="new-password" placeholder="Masukkan password DB (kosongkan jika memakai .env)">
    <button type="submit">Pasang &amp; impor data</button>
  </form>
  <?php endif; ?>
</div>
</body></html>
