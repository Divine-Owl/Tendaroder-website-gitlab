<?php
/**
 * install.php — one-shot web installer for shared hosting (no shell).
 *
 * Flow: open https://your-domain.com/install.php once; fill/confirm the
 * database details (prefilled from .env); the script creates the database
 * if allowed, imports the bundled plain-SQL dump, writes the DB_* values
 * back into .env, and removes itself. Re-run is blocked once the app is
 * installed.
 */

declare(strict_types=1);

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
        $env[$k] = trim($v);
    }
    return $env;
}

function envWrite(string $file, array $env): void {
    $out = '';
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
    foreach ($env as $k => $v) $out .= $k . '=' . $v . "\n";
    file_put_contents($file, $out);
}

function splitSql(string $sql): array {
    $lines = preg_split('/\R/', $sql);
    $statements = [];
    $buf = '';
    foreach ($lines as $line) {
        $t = trim($line);
        if ($t === '' || str_starts_with($t, '--') || str_starts_with($t, '/*')) continue;
        $buf .= $line . "\n";
        if (str_ends_with(rtrim($line), ';')) {
            $statements[] = $buf;
            $buf = '';
        }
    }
    if (trim($buf) !== '') $statements[] = $buf;
    return $statements;
}

$env = is_file($ENV_FILE) ? envRead($ENV_FILE) : [];
$token = $_POST['token'] ?? '';
$expected = hash('sha256', $ROOT);

$installed = is_file($LOCK);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($expected, $token)) {
    $host = trim($_POST['db_host'] ?? ($env['DB_HOST'] ?? '127.0.0.1'));
    $port = trim($_POST['db_port'] ?? ($env['DB_PORT'] ?? '3306'));
    $name = trim($_POST['db_database'] ?? ($env['DB_DATABASE'] ?? ''));
    $user = trim($_POST['db_username'] ?? ($env['DB_USERNAME'] ?? ''));
    $pass = (string) ($_POST['db_password'] ?? ($env['DB_PASSWORD'] ?? ''));

    $errors = [];
    if ($name === '' || $user === '') $errors[] = 'Database name and username are required.';

    $pdo = null;
    if (!$errors) {
        try {
            // connect server-level first so we can create the database if needed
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
            // Execute the dump in one call, exactly as phpMyAdmin would —
            // the dump's own SET FOREIGN_KEY_CHECKS=0 preamble then applies.
            $pdo->exec($sql);
            $applied = 1;
            if ($applied === 0) $errors[] = 'The SQL dump appears empty.';
        } catch (Throwable $e) {
            $errors[] = 'Import failed: ' . $e->getMessage();
        }
    } elseif (!$errors) {
        $errors[] = 'Bundled SQL dump not found at database/dumps/install.sql';
    }

    if (!$errors) {
        // write the verified credentials back into .env
        $env['DB_HOST'] = $host;
        $env['DB_PORT'] = $port;
        $env['DB_DATABASE'] = $name;
        $env['DB_USERNAME'] = $user;
        $env['DB_PASSWORD'] = $pass;
        $env['DB_CONNECTION'] = 'mysql';
        if (empty($env['APP_KEY'])) {
            $env['APP_KEY'] = 'base64:' . base64_encode(random_bytes(32));
        }
        envWrite($ENV_FILE, $env);
        @file_put_contents($LOCK, date('c'));
        // self-delete
        @unlink(__FILE__);
        header('Location: ' . (($env['APP_URL'] ?? '') ?: '/'));
        exit;
    }
}

$installedMark = $installed ? 'already-installed' : '';
$tokenNow = hash('sha256', $ROOT);
$dbHost = $env['DB_HOST'] ?? '127.0.0.1';
$dbPort = $env['DB_PORT'] ?? '3306';
$dbName = $env['DB_DATABASE'] ?? '';
$dbUser = $env['DB_USERNAME'] ?? '';
$dbPass = $env['DB_PASSWORD'] ?? '';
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
    <div class="err"><strong>Belum berhasil:</strong><ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <?php if ($installedMark): ?>
    <div class="ok">Website sudah terpasang. Jika Anda ingin memaksa ulang, hapus <code>storage/framework/installed.lock</code> lalu buka halaman ini lagi.</div>
  <?php else: ?>
  <form method="post">
    <input type="hidden" name="token" value="<?= htmlspecialchars($tokenNow) ?>">
    <label for="db_host">Host</label>
    <input id="db_host" name="db_host" value="<?= htmlspecialchars($dbHost) ?>">
    <label for="db_port">Port</label>
    <input id="db_port" name="db_port" value="<?= htmlspecialchars($dbPort) ?>">
    <label for="db_database">Nama database</label>
    <input id="db_database" name="db_database" required value="<?= htmlspecialchars($dbName) ?>">
    <label for="db_username">Username database</label>
    <input id="db_username" name="db_username" required value="<?= htmlspecialchars($dbUser) ?>">
    <label for="db_password">Password database</label>
    <input id="db_password" name="db_password" type="password" value="<?= htmlspecialchars($dbPass) ?>">
    <button type="submit">Pasang &amp; impor data</button>
  </form>
  <?php endif; ?>
</div>
</body></html>
