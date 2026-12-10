<?php

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helper.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('modules/dashboard/index.php');
}

$error = '';
$emailInput = '';

if (is_post()) {
    require_csrf();

    $emailInput = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($emailInput === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (attempt_login($emailInput, $password)) {
        set_flash('success', 'Selamat datang, ' . ($_SESSION['user']['nama'] ?? 'Pengguna') . '.');
        redirect('modules/dashboard/index.php');
    } else {
        $error = 'Email atau kata sandi salah.';
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Literata:opsz,wght@7..72,500;7..72,600;7..72,700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/theme.css')) ?>" rel="stylesheet">
</head>

<body class="login-page d-flex align-items-center min-vh-100 py-4">
    <div class="container">
        <div class="login-shell mx-auto">
            <div class="row g-0">
                <div class="col-lg-5 login-brand-panel p-4 p-md-5 d-flex flex-column justify-content-between">
                    <div>
                        <h1 class="mb-3"><?= e(APP_NAME) ?></h1>
                        <p class="login-brand-subtitle mb-0">
                            Kelola katalog buku, persediaan stok, serta transaksi penjualan dan pembelian dalam satu tempat.
                        </p>
                    </div>
                    <div class="small opacity-75 pt-4 mt-4 border-top border-light border-opacity-25">
                        Akses berbasis peran pengguna
                    </div>
                </div>

                <div class="col-lg-7 bg-white p-4 p-md-5">
                    <h2 class="h4 mb-1">Login</h2>
                    <p class="text-muted small mb-4">Masukkan email dan kata sandi Anda untuk melanjutkan.</p>

                    <?php if ($flash !== null): ?>
                        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible show" role="alert">
                            <?= e($flash['message'] ?? '') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(base_url('login.php')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($emailInput) ?>" placeholder="nama@tokobuku.test" required autofocus>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Kata Sandi</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan kata sandi" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <p class="photo-credit">
        Foto oleh
        <a href="https://unsplash.com/photos/a-long-row-of-books-in-a-library-xYyJAC0IdyI" target="_blank" rel="noopener">
            Zetong Li</a>
        di
        <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a>
    </p>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>