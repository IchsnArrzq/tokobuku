<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('penjualan.read');

$q = trim((string) ($_GET['q'] ?? ''));
$dari = trim((string) ($_GET['dari'] ?? ''));
$sampai = trim((string) ($_GET['sampai'] ?? ''));
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));

$conditions = [];
$params = [];

if ($q !== '') {
    $conditions[] = "(p.no_faktur LIKE :q_faktur ESCAPE '\\\\' OR COALESCE(pl.nama, 'Pelanggan Umum') LIKE :q_pelanggan ESCAPE '\\\\' OR u.nama LIKE :q_kasir ESCAPE '\\\\')";
    $likeVal = '%' . like_escape($q) . '%';
    $params['q_faktur'] = $likeVal;
    $params['q_pelanggan'] = $likeVal;
    $params['q_kasir'] = $likeVal;
}

if ($dari !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $conditions[] = 'DATE(p.created_at) >= :dari';
    $params['dari'] = $dari;
} else {
    $dari = '';
}

if ($sampai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $conditions[] = 'DATE(p.created_at) <= :sampai';
    $params['sampai'] = $sampai;
} else {
    $sampai = '';
}

$whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$countSql = "SELECT COUNT(*)
             FROM penjualan p
             LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
             INNER JOIN users u ON u.id = p.user_id
             $whereSql";
$countStmt = db()->prepare($countSql);
foreach ($params as $k => $v) {
    $countStmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
}
$countStmt->execute();
$totalRows = (int) $countStmt->fetchColumn();

$pagination = paginate_params($totalRows, 10, $requestedPage);

$listSql = "SELECT p.id,
                   p.no_faktur,
                   p.total,
                   p.created_at,
                   pl.nama AS pelanggan_nama,
                   u.nama AS kasir_nama,
                   COALESCE(SUM(dp.qty), 0) AS total_qty
            FROM penjualan p
            LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
            INNER JOIN users u ON u.id = p.user_id
            LEFT JOIN detail_penjualan dp ON dp.penjualan_id = p.id
            $whereSql
            GROUP BY p.id, p.no_faktur, p.total, p.created_at, pl.nama, u.nama
            ORDER BY p.id DESC
            LIMIT :limit OFFSET :offset";

$stmt = db()->prepare($listSql);
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$sales = $stmt->fetchAll();

$pageTitle = 'Riwayat Penjualan';
$activeMenu = 'penjualan';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Riwayat Penjualan</h1>
        <p class="text-muted mb-0">Daftar transaksi penjualan dan cetak struk faktur.</p>
    </div>
    <?php if (can('penjualan.create')): ?>
        <a href="<?= e(base_url('modules/penjualan/create.php')) ?>" class="btn btn-primary">
            <i class="bi bi-cart-plus me-1"></i> Transaksi Kasir
        </a>
    <?php endif; ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(base_url('modules/penjualan/index.php')) ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small text-muted mb-1">Pencarian</label>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Cari no. faktur, pelanggan, atau kasir...">
            </div>
            <div class="col-md-3">
                <label for="dari" class="form-label small text-muted mb-1">Dari Tanggal</label>
                <input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari) ?>">
            </div>
            <div class="col-md-3">
                <label for="sampai" class="form-label small text-muted mb-1">Sampai Tanggal</label>
                <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai) ?>">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-search me-1"></i> Filter
                </button>
                <?php if ($q !== '' || $dari !== '' || $sampai !== ''): ?>
                    <a href="<?= e(base_url('modules/penjualan/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 55px;">#</th>
                        <th>No. Faktur</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Kasir</th>
                        <th class="text-center">Jumlah Buku</th>
                        <th class="text-end">Total</th>
                        <th class="text-end" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <?php if ($q !== '' || $dari !== '' || $sampai !== ''): ?>
                                    Transaksi penjualan tidak ditemukan.
                                <?php else: ?>
                                    Belum ada transaksi penjualan.<?php if (can('penjualan.create')): ?> <a href="<?= e(base_url('modules/penjualan/create.php')) ?>" class="fw-semibold text-decoration-none">Buat transaksi pertama.</a><?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sales as $index => $row): ?>
                            <tr>
                                <td><?= $pagination['offset'] + $index + 1 ?></td>
                                <td class="fw-semibold"><code><?= e($row['no_faktur']) ?></code></td>
                                <td class="small text-muted"><?= e(format_tanggal($row['created_at'])) ?></td>
                                <td><?= e($row['pelanggan_nama'] ?? 'Pelanggan Umum') ?></td>
                                <td><?= e($row['kasir_nama']) ?></td>
                                <td class="text-center"><span class="badge text-bg-secondary"><?= (int) $row['total_qty'] ?></span></td>
                                <td class="text-end fw-semibold"><?= e(format_rupiah($row['total'])) ?></td>
                                <td class="text-end">
                                    <a href="<?= e(base_url('modules/penjualan/detail.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-receipt me-1"></i> Struk
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php
        render_pagination($pagination, 'modules/penjualan/index.php', [
            'q' => $q,
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
        ?>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
