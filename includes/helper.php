<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    if ($path === '') {
        return BASE_URL;
    }

    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $submitted = $token ?? ($_POST['csrf_token'] ?? '');

    if (!is_string($sessionToken) || !is_string($submitted) || $sessionToken === '' || $submitted === '') {
        return false;
    }

    return hash_equals($sessionToken, $submitted);
}

function require_csrf(): void
{
    if (!is_post() || !verify_csrf()) {
        http_response_code(403);
        $pageTitle = '403 Akses Ditolak';
        $activeMenu = '';
        if (function_exists('is_logged_in') && is_logged_in()) {
            require __DIR__ . '/header.php';
            echo '<div class="card border-danger shadow-sm"><div class="card-body text-center py-5">';
            echo '<h1 class="display-5 text-danger fw-bold">403</h1>';
            echo '<h2 class="h4 mb-3">403 Akses Ditolak</h2>';
            echo '<p class="text-muted mb-4">Token keamanan (CSRF) tidak valid atau sesi form telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.</p>';
            echo '<a href="' . e(base_url('modules/dashboard/index.php')) . '" class="btn btn-primary">Kembali ke Dashboard</a>';
            echo '</div></div>';
            require __DIR__ . '/footer.php';
        } else {
            echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>403 Akses Ditolak</title>';
            echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>';
            echo '<body class="bg-light d-flex align-items-center min-vh-100"><div class="container"><div class="row justify-content-center"><div class="col-md-6">';
            echo '<div class="card border-danger shadow-sm"><div class="card-body text-center p-5">';
            echo '<h1 class="display-5 text-danger fw-bold">403</h1><h2 class="h4 mb-3">403 Akses Ditolak</h2>';
            echo '<p class="text-muted mb-4">Token keamanan (CSRF) tidak valid atau sesi form telah kedaluwarsa.</p>';
            echo '<a href="' . e(base_url('login.php')) . '" class="btn btn-primary">Kembali ke Login</a>';
            echo '</div></div></div></div></div></body></html>';
        }
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function format_rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_tanggal(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '-';
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    return date('d/m/Y H:i', $timestamp);
}

function render_forbidden(string $message = 'Anda tidak memiliki hak akses untuk membuka halaman atau menjalankan aksi ini.'): never
{
    http_response_code(403);
    $pageTitle = '403 Akses Ditolak';
    $activeMenu = '';

    require __DIR__ . '/header.php';
?>
    <div class="row justify-content-center mt-4">
        <div class="col-lg-7">
            <div class="card border-danger shadow-sm">
                <div class="card-body text-center p-5">
                    <div class="text-danger mb-3">
                        <i class="bi bi-shield-lock-fill" style="font-size: 3rem;"></i>
                    </div>
                    <h1 class="h3 fw-bold text-danger mb-2">403 Akses Ditolak</h1>
                    <p class="text-muted mb-4"><?= e($message) ?></p>
                    <a href="<?= e(base_url('modules/dashboard/index.php')) ?>" class="btn btn-primary">
                        <i class="bi bi-house-door me-1"></i> Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php
    require __DIR__ . '/footer.php';
    exit;
}

function render_module_stub(string $title, string $activeMenu, string $description, string $prefix, bool $hasUpdateDelete = true): void
{
    $pageTitle = $title;
    require __DIR__ . '/header.php';
?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1"><?= e($title) ?></h1>
            <p class="text-muted mb-0"><?= e($description) ?></p>
        </div>
        <?php if (can($prefix . '.create')): ?>
            <a href="<?= e(base_url('modules/' . $activeMenu . '/create.php')) ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah <?= e($title) ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <p class="text-muted mb-3">Halaman modul <strong><?= e($title) ?></strong> sudah dilindungi hak akses server (<code><?= e($prefix . '.read') ?></code>).</p>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($hasUpdateDelete && can($prefix . '.update')): ?>
                    <a href="<?= e(base_url('modules/' . $activeMenu . '/edit.php')) ?>" class="btn btn-sm btn-outline-warning">
                        <i class="bi bi-pencil-square me-1"></i> Contoh Tombol Ubah
                    </a>
                <?php endif; ?>
                <?php if ($hasUpdateDelete && can($prefix . '.delete')): ?>
                    <form method="post" action="<?= e(base_url('modules/' . $activeMenu . '/delete.php')) ?>" class="d-inline" data-confirm="Uji aksi hapus pada modul <?= e($title) ?>?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash me-1"></i> Contoh Tombol Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php
    require __DIR__ . '/footer.php';
}

function render_action_stub(string $title, string $activeMenu, string $permissionCode): void
{
    $pageTitle = $title;
    require __DIR__ . '/header.php';
?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= e($title) ?></h1>
        <a href="<?= e(base_url('modules/' . $activeMenu . '/index.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
    </div>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <p class="mb-0 text-muted">Akses server terverifikasi untuk hak akses <code><?= e($permissionCode) ?></code>. Form lengkap akan diimplementasikan pada tahap modul berikutnya.</p>
        </div>
    </div>
<?php
    require __DIR__ . '/footer.php';
}

function like_escape(string $value): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
}

function paginate_params(int $totalRows, int $perPage = 10, int $requestedPage = 1): array
{
    $perPage = max(1, $perPage);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page = max(1, min($requestedPage, $totalPages));
    $offset = ($page - 1) * $perPage;

    return [
        'total_rows' => $totalRows,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
        'page' => $page,
        'offset' => $offset,
    ];
}

function render_pagination(array $pagination, string $basePath, array $queryParams = []): void
{
    $totalPages = (int) ($pagination['total_pages'] ?? 1);
    $currentPage = (int) ($pagination['page'] ?? 1);
    $totalRows = (int) ($pagination['total_rows'] ?? 0);

    if ($totalRows === 0) {
        return;
    }

    $buildUrl = static function (int $targetPage) use ($basePath, $queryParams): string {
        $params = array_filter(
            $queryParams,
            static fn(mixed $v): bool => $v !== '' && $v !== null
        );
        $params['page'] = $targetPage;
        return base_url($basePath . '?' . http_build_query($params));
    };
?>
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3">
        <div class="small text-muted">
            Halaman <?= $currentPage ?> dari <?= $totalPages ?> (Total <?= $totalRows ?> data)
        </div>
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Navigasi halaman">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e($buildUrl(max(1, $currentPage - 1))) ?>" aria-label="Sebelumnya">&laquo;</a>
                    </li>
                    <?php
                    $start = max(1, $currentPage - 2);
                    $end = min($totalPages, $currentPage + 2);
                    for ($p = $start; $p <= $end; $p++):
                    ?>
                        <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($buildUrl($p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e($buildUrl(min($totalPages, $currentPage + 1))) ?>" aria-label="Berikutnya">&raquo;</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
<?php
}
