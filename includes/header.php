<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$activeMenu = $activeMenu ?? '';
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Literata:opsz,wght@7..72,500;7..72,600;7..72,700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/theme.css')) ?>" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark app-navbar sticky-top">
        <div class="container-fluid flex-nowrap">
            <button class="btn btn-outline-light d-lg-none me-2 flex-shrink-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" aria-controls="sidebarOffcanvas" aria-label="Buka Menu">
                <i class="bi bi-list"></i>
            </button>
            <a class="navbar-brand d-flex align-items-center gap-2 me-2 overflow-hidden" href="<?= e(base_url('modules/dashboard/index.php')) ?>">
                <i class="bi bi-book-half flex-shrink-0"></i>
                <span class="navbar-brand-text"><?= e(APP_NAME) ?></span>
            </a>
            <?php if ($user !== null): ?>
                <div class="ms-auto d-flex align-items-center gap-2 gap-sm-3 flex-shrink-0">
                    <div class="text-white text-end d-none d-sm-block">
                        <div class="small fw-semibold lh-1"><?= e($user['nama']) ?></div>
                        <span class="badge app-role-badge mt-1"><?= e($user['role_nama']) ?></span>
                    </div>
                    <form method="post" action="<?= e(base_url('logout.php')) ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-light btn-sm text-nowrap">
                            <i class="bi bi-box-arrow-right me-1"></i> Keluar
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <?php
            $renderSidebarNav = static function (string $activeMenu): void {
            ?>
                <ul class="nav nav-pills flex-column gap-1">
                    <li class="nav-item">
                        <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= e(base_url('modules/dashboard/index.php')) ?>">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>

                    <?php if (can_any(['buku.read', 'kategori.read', 'penulis.read', 'penerbit.read'])): ?>
                        <li class="sidebar-heading mt-3 mb-1 px-3">Katalog Buku</li>
                    <?php endif; ?>
                    <?php if (can('buku.read')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'buku' ? 'active' : '' ?>" href="<?= e(base_url('modules/buku/index.php')) ?>">
                                <i class="bi bi-journal-bookmark me-2"></i> Data Buku
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (can('kategori.read')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'kategori' ? 'active' : '' ?>" href="<?= e(base_url('modules/kategori/index.php')) ?>">
                                <i class="bi bi-tags me-2"></i> Kategori
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (can('penulis.read')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'penulis' ? 'active' : '' ?>" href="<?= e(base_url('modules/penulis/index.php')) ?>">
                                <i class="bi bi-pen me-2"></i> Penulis
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (can('penerbit.read')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'penerbit' ? 'active' : '' ?>" href="<?= e(base_url('modules/penerbit/index.php')) ?>">
                                <i class="bi bi-building me-2"></i> Penerbit
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (can_any(['pelanggan.read', 'penjualan.read', 'penjualan.create', 'pembelian.read', 'pembelian.create', 'laporan.read'])): ?>
                        <li class="sidebar-heading mt-3 mb-1 px-3">Transaksi &amp; Laporan</li>
                    <?php endif; ?>
                    <?php if (can('pelanggan.read')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'pelanggan' ? 'active' : '' ?>" href="<?= e(base_url('modules/pelanggan/index.php')) ?>">
                                <i class="bi bi-people me-2"></i> Pelanggan
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (can_any(['penjualan.read', 'penjualan.create'])): ?>
                        <?php $penjualanUrl = can('penjualan.read') ? 'modules/penjualan/index.php' : 'modules/penjualan/create.php'; ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'penjualan' ? 'active' : '' ?>" href="<?= e(base_url($penjualanUrl)) ?>">
                                <i class="bi bi-cart-check me-2"></i> Penjualan
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (can_any(['pembelian.read', 'pembelian.create'])): ?>
                        <?php $pembelianUrl = can('pembelian.read') ? 'modules/pembelian/index.php' : 'modules/pembelian/create.php'; ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'pembelian' ? 'active' : '' ?>" href="<?= e(base_url($pembelianUrl)) ?>">
                                <i class="bi bi-box-seam me-2"></i> Pembelian / Stok Masuk
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (can('laporan.read')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>" href="<?= e(base_url('modules/laporan/index.php')) ?>">
                                <i class="bi bi-bar-chart-line me-2"></i> Laporan
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (can_any(['user.read', 'role.manage'])): ?>
                        <li class="sidebar-heading mt-3 mb-1 px-3">Administrasi</li>
                    <?php endif; ?>
                    <?php if (can('user.read')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'users' ? 'active' : '' ?>" href="<?= e(base_url('modules/users/index.php')) ?>">
                                <i class="bi bi-person-badge me-2"></i> Manajemen User
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (can('role.manage')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeMenu === 'roles' ? 'active' : '' ?>" href="<?= e(base_url('modules/roles/index.php')) ?>">
                                <i class="bi bi-shield-check me-2"></i> Manajemen Role
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            <?php
            };
            ?>

            <aside id="sidebar" class="col-lg-3 col-xl-2 d-none d-lg-block sidebar py-3">
                <?php $renderSidebarNav($activeMenu); ?>
            </aside>

            <div class="offcanvas offcanvas-start d-lg-none app-offcanvas" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
                <div class="offcanvas-header border-bottom">
                    <h5 class="offcanvas-title fw-semibold" id="sidebarOffcanvasLabel">Menu Navigasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
                </div>
                <div class="offcanvas-body">
                    <?php if ($user !== null): ?>
                        <div class="mb-3 p-2 rounded border app-mobile-user">
                            <div class="fw-semibold small"><?= e($user['nama']) ?></div>
                            <span class="badge app-role-badge mt-1"><?= e($user['role_nama']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php $renderSidebarNav($activeMenu); ?>
                </div>
            </div>

            <main class="col-lg-9 col-xl-10 px-3 px-md-4 py-4 d-flex flex-column min-vh-main">
                <?php if ($flash !== null): ?>
                    <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
                        <?= e($flash['message'] ?? '') ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                <?php endif; ?>