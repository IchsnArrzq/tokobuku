<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_NAME', 'Sudut Baca');
define('APP_LOG_FILE', APP_ROOT . '/storage/logs/app.log');

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function app_log(string $message, ?Throwable $e = null): void
{
    $logDir = dirname(APP_LOG_FILE);
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }

    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    if ($e !== null) {
        $entry .= sprintf(
            ' | %s: %s in %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
    }
    $entry .= PHP_EOL;

    if (@file_put_contents(APP_LOG_FILE, $entry, FILE_APPEND | LOCK_EX) === false) {
        error_log($entry);
    }
}

set_exception_handler(static function (Throwable $e): void {
    app_log('Uncaught exception', $e);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Terjadi kesalahan sistem. Detail telah dicatat ke log.\n");
        exit(1);
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>Kesalahan Sistem - ' . htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') . '</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>';
    echo '<body class="bg-light d-flex align-items-center min-vh-100"><div class="container"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">';
    echo '<div class="card border-0 shadow-sm"><div class="card-body text-center p-4 p-sm-5">';
    echo '<h1 class="h4 text-danger fw-bold mb-2">Terjadi Kesalahan Sistem</h1>';
    echo '<p class="text-muted mb-4">Maaf, sistem mengalami kendala saat memproses permintaan Anda. Silakan coba beberapa saat lagi atau hubungi administrator.</p>';
    echo '<a href="javascript:history.back()" class="btn btn-outline-secondary">Kembali</a>';
    echo '</div></div></div></div></div></body></html>';
    exit(1);
});

$localConfigPath = __DIR__ . '/config.local.php';
if (!is_file($localConfigPath)) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Konfigurasi Belum Tersedia</title></head>';
    echo '<body style="font-family:sans-serif;padding:2rem;">';
    echo '<h1>Konfigurasi Lokal Belum Ditemukan</h1>';
    echo '<p>Salin file <code>config/config.local.example.php</code> menjadi <code>config/config.local.php</code> lalu sesuaikan pengaturan database dan <code>base_url</code>.</p>';
    echo '</body></html>';
    exit;
}

$localConfig = require $localConfigPath;
if (!is_array($localConfig)) {
    http_response_code(500);
    exit('Format config/config.local.php tidak valid.');
}

define('DB_HOST', (string) ($localConfig['host'] ?? 'localhost'));
define('DB_NAME', (string) ($localConfig['db'] ?? 'toko_buku'));
define('DB_USER', (string) ($localConfig['user'] ?? 'root'));
define('DB_PASS', (string) ($localConfig['pass'] ?? ''));
define('BASE_URL', rtrim((string) ($localConfig['base_url'] ?? 'http://localhost/tokobuku'), '/'));

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
