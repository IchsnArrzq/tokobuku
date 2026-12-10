<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_login();

$user = current_user();
$pdo = db();

$canViewBooks = can('buku.read');
$canViewSales = can_any(['penjualan.read', 'laporan.read']);

$bookSummary = ['total_judul' => 0, 'total_stok' => 0];
$lowStockCount = 0;

if ($canViewBooks) {
    $bookSummary = $pdo->query(
        'SELECT COUNT(*) AS total_judul, COALESCE(SUM(stok), 0) AS total_stok FROM buku'
    )->fetch() ?: $bookSummary;

    $lowStmt = $pdo->prepare('SELECT COUNT(*) FROM buku WHERE stok < :batas');
    $lowStmt->bindValue(':batas', 5, PDO::PARAM_INT);
    $lowStmt->execute();
    $lowStockCount = (int) $lowStmt->fetchColumn();
}

$todaySales = ['jumlah_transaksi' => 0, 'total_omzet' => 0];
$monthSales = ['jumlah_transaksi' => 0, 'total_omzet' => 0];
$chartLabels = [];
$chartValues = [];
$topBooks = [];
$recentSales = [];

if ($canViewSales) {
    $todayStart = date('Y-m-d 00:00:00');
    $tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

    $todayStmt = $pdo->prepare(
        'SELECT COUNT(*) AS jumlah_transaksi, COALESCE(SUM(total), 0) AS total_omzet
         FROM penjualan
         WHERE created_at >= :start AND created_at < :end'
    );
    $todayStmt->execute(['start' => $todayStart, 'end' => $tomorrowStart]);
    $todaySales = $todayStmt->fetch() ?: $todaySales;

    $monthStart = date('Y-m-01 00:00:00');
    $nextMonthStart = date('Y-m-01 00:00:00', strtotime('first day of next month'));

    $monthStmt = $pdo->prepare(
        'SELECT COUNT(*) AS jumlah_transaksi, COALESCE(SUM(total), 0) AS total_omzet
         FROM penjualan
         WHERE created_at >= :start AND created_at < :end'
    );
    $monthStmt->execute(['start' => $monthStart, 'end' => $nextMonthStart]);
    $monthSales = $monthStmt->fetch() ?: $monthSales;

    $sevenDaysStart = date('Y-m-d 00:00:00', strtotime('-6 days'));
    $chartStmt = $pdo->prepare(
        'SELECT DATE(created_at) AS tanggal, COALESCE(SUM(total), 0) AS total_omzet
         FROM penjualan
         WHERE created_at >= :start AND created_at < :end
         GROUP BY DATE(created_at)
         ORDER BY tanggal ASC'
    );
    $chartStmt->execute(['start' => $sevenDaysStart, 'end' => $tomorrowStart]);
    $dailyMap = [];
    foreach ($chartStmt->fetchAll() as $row) {
        $dailyMap[(string) $row['tanggal']] = (float) $row['total_omzet'];
    }

    for ($i = 6; $i >= 0; $i--) {
        $ts = strtotime('-' . $i . ' days');
        $dateKey = date('Y-m-d', $ts);
        $chartLabels[] = date('d/m', $ts);
        $chartValues[] = $dailyMap[$dateKey] ?? 0.0;
    }

    $topStmt = $pdo->prepare(
        'SELECT b.id,
                b.judul,
                COALESCE(SUM(dp.qty), 0) AS terjual,
                COALESCE(SUM(dp.subtotal), 0) AS omzet
         FROM detail_penjualan dp
         INNER JOIN penjualan p ON p.id = dp.penjualan_id
         INNER JOIN buku b ON b.id = dp.buku_id
         WHERE p.created_at >= :start AND p.created_at < :end
         GROUP BY b.id, b.judul
         ORDER BY terjual DESC, omzet DESC
         LIMIT 5'
    );
    $topStmt->execute(['start' => $monthStart, 'end' => $nextMonthStart]);
    $topBooks = $topStmt->fetchAll();

    $recentStmt = $pdo->query(
        'SELECT p.id,
                p.no_faktur,
                p.total,
                p.created_at,
                COALESCE(pl.nama, \'Pelanggan Umum\') AS pelanggan_nama
         FROM penjualan p
         LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
         ORDER BY p.created_at DESC, p.id DESC
         LIMIT 5'
    );
    $recentSales = $recentStmt->fetchAll();
}

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Dashboard</h1>
        <p class="text-muted mb-0">
            Selamat datang, <strong><?= e($user['nama'] ?? '-') ?></strong>
            <span class="badge app-role-badge ms-1"><?= e($user['role_nama'] ?? '-') ?></span>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (can('penjualan.create')): ?>
            <a href="<?= e(base_url('modules/penjualan/create.php')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-cart-plus me-1"></i> Kasir Penjualan
            </a>
        <?php endif; ?>
        <?php if (can('pembelian.create')): ?>
            <a href="<?= e(base_url('modules/pembelian/create.php')) ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-box-arrow-in-down me-1"></i> Catat Stok Masuk
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($canViewBooks || $canViewSales): ?>
    <div class="row g-3 mb-3">
        <?php if ($canViewBooks): ?>
            <div class="<?= $canViewSales ? 'col-md-4' : 'col-12' ?>">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="stat-label">Total Buku</div>
                        <div class="stat-value mt-2"><?= (int) $bookSummary['total_judul'] ?></div>
                        <div class="stat-note mt-2">Total stok: <?= (int) $bookSummary['total_stok'] ?> eksemplar</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($canViewSales): ?>
            <div class="<?= $canViewBooks ? 'col-md-4' : 'col-md-6' ?>">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="stat-label">Penjualan Hari Ini</div>
                        <div class="stat-value mt-2"><?= e(format_rupiah($todaySales['total_omzet'])) ?></div>
                        <div class="stat-note mt-2"><?= (int) $todaySales['jumlah_transaksi'] ?> transaksi hari ini</div>
                    </div>
                </div>
            </div>

            <div class="<?= $canViewBooks ? 'col-md-4' : 'col-md-6' ?>">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="stat-label">Pendapatan Bulan Ini</div>
                        <div class="stat-value mt-2"><?= e(format_rupiah($monthSales['total_omzet'])) ?></div>
                        <div class="stat-note mt-2"><?= (int) $monthSales['jumlah_transaksi'] ?> transaksi bulan <?= e(date('m/Y')) ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($canViewBooks): ?>
    <div class="stock-status-bar <?= $lowStockCount > 0 ? 'stock-status-bar--warn' : '' ?> d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <?php if ($lowStockCount > 0): ?>
            <span>
                <strong>Stok Menipis:</strong> Terdapat <?= $lowStockCount ?> judul buku dengan stok kurang dari 5 eksemplar.
            </span>
            <a href="<?= e(base_url('modules/buku/index.php')) ?>" class="small fw-semibold text-decoration-none">
                Periksa Data Buku &rarr;
            </a>
        <?php else: ?>
            <span class="text-muted">Status stok: Semua buku memiliki stok aman (&ge; 5 eksemplar).</span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($canViewSales): ?>
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0">Grafik Penjualan 7 Hari Terakhir</h2>
                    <?php if (can('laporan.read')): ?>
                        <a href="<?= e(base_url('modules/laporan/index.php')) ?>" class="btn btn-sm btn-outline-primary">Lihat Laporan</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div style="height: 290px;">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0">Buku Terlaris Bulan Ini</h2>
                    <?php if (can('buku.read')): ?>
                        <a href="<?= e(base_url('modules/buku/index.php')) ?>" class="btn btn-sm btn-outline-primary">Katalog</a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($topBooks)): ?>
                        <div class="p-4 text-center text-muted">
                            Belum ada penjualan buku pada bulan ini.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Judul Buku</th>
                                        <th class="text-center">Terjual</th>
                                        <th class="text-end">Omzet</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topBooks as $idx => $item): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold small"><?= ($idx + 1) ?>. <?= e($item['judul']) ?></div>
                                            </td>
                                            <td class="text-center fw-semibold"><?= (int) $item['terjual'] ?></td>
                                            <td class="text-end small text-nowrap"><?= e(format_rupiah($item['omzet'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Transaksi Terakhir</h2>
            <?php if (can('penjualan.read')): ?>
                <a href="<?= e(base_url('modules/penjualan/index.php')) ?>" class="btn btn-sm btn-outline-primary">Semua Transaksi</a>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <?php if (empty($recentSales)): ?>
                <div class="p-4 text-center text-muted">
                    Belum ada transaksi penjualan.<?php if (can('penjualan.create')): ?> <a href="<?= e(base_url('modules/penjualan/create.php')) ?>" class="fw-semibold text-decoration-none">Buat transaksi pertama.</a><?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th class="text-end">Total</th>
                                <?php if (can('penjualan.read')): ?>
                                    <th class="text-end">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSales as $sale): ?>
                                <tr>
                                    <td class="fw-semibold"><code><?= e($sale['no_faktur']) ?></code></td>
                                    <td class="small text-muted"><?= e(format_tanggal($sale['created_at'])) ?></td>
                                    <td><?= e($sale['pelanggan_nama']) ?></td>
                                    <td class="text-end fw-semibold text-nowrap"><?= e(format_rupiah($sale['total'])) ?></td>
                                    <?php if (can('penjualan.read')): ?>
                                        <td class="text-end">
                                            <a href="<?= e(base_url('modules/penjualan/detail.php?id=' . (int) $sale['id'])) ?>" class="btn btn-sm btn-outline-primary">Struk</a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php elseif (!$canViewBooks): ?>
    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5 mb-2">Informasi Akun</h2>
            <p class="text-muted mb-0">Anda masuk sebagai <strong><?= e($user['nama'] ?? '-') ?></strong> (<?= e($user['email'] ?? '-') ?>) dengan role <span class="badge app-role-badge"><?= e($user['role_nama'] ?? '-') ?></span>.</p>
        </div>
    </div>
<?php endif; ?>

<?php if ($canViewSales): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('salesChart');
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        const labels = <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const values = <?= json_encode($chartValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const styles = getComputedStyle(document.documentElement);
        const forest = (styles.getPropertyValue('--forest') || '#1f3d36').trim();
        const line = (styles.getPropertyValue('--line') || '#dfe2db').trim();

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Penjualan (Rp)',
                    data: values,
                    backgroundColor: forest,
                    borderColor: forest,
                    borderWidth: 0,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return 'Rp ' + Math.round(ctx.parsed.y || 0).toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: line },
                        ticks: {
                            callback: function (value) {
                                return 'Rp ' + Number(value).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    });
    </script>
<?php endif; ?>
<?php
require __DIR__ . '/../../includes/footer.php';
