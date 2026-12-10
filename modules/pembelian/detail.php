<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('pembelian.read');

$id = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare(
    'SELECT pb.id,
            pb.no_pembelian,
            pb.supplier,
            pb.total,
            pb.created_at,
            u.nama AS petugas_nama
     FROM pembelian pb
     INNER JOIN users u ON u.id = pb.user_id
     WHERE pb.id = :id
     LIMIT 1'
);
$stmt->execute(['id' => $id]);
$purchase = $stmt->fetch();

if (!$purchase) {
    set_flash('danger', 'Data pembelian tidak ditemukan.');
    redirect('modules/pembelian/index.php');
}

$detailStmt = db()->prepare(
    'SELECT dp.qty, dp.harga, dp.subtotal, b.judul, b.isbn
     FROM detail_pembelian dp
     INNER JOIN buku b ON b.id = dp.buku_id
     WHERE dp.pembelian_id = :pembelian_id
     ORDER BY dp.id ASC'
);
$detailStmt->execute(['pembelian_id' => $id]);
$items = $detailStmt->fetchAll();

$pageTitle = 'Detail Pembelian ' . $purchase['no_pembelian'];
$activeMenu = 'pembelian';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
    <div>
        <h1 class="h3 mb-1">Detail Pembelian</h1>
        <p class="text-muted mb-0">Nomor <code><?= e($purchase['no_pembelian']) ?></code></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('modules/pembelian/index.php')) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Riwayat
        </a>
        <?php if (can('pembelian.create')): ?>
            <a href="<?= e(base_url('modules/pembelian/create.php')) ?>" class="btn btn-outline-primary">
                <i class="bi bi-box-arrow-in-down me-1"></i> Catat Pembelian Baru
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<div class="card shadow-sm border-0 receipt-card">
    <div class="card-body p-3 p-sm-4">
        <div class="text-center border-bottom pb-3 mb-3">
            <h2 class="h4 fw-bold mb-1"><?= e(APP_NAME) ?></h2>
            <p class="text-muted small mb-0">Bukti Pencatatan Pembelian / Stok Masuk</p>
        </div>

        <div class="row g-2 small mb-4">
            <div class="col-sm-6">
                <div><span class="text-muted">No. Pembelian:</span> <strong><?= e($purchase['no_pembelian']) ?></strong></div>
                <div><span class="text-muted">Tanggal:</span> <?= e(format_tanggal($purchase['created_at'])) ?></div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div><span class="text-muted">Supplier:</span> <strong><?= e(($purchase['supplier'] ?? '') !== '' ? $purchase['supplier'] : '-') ?></strong></div>
                <div><span class="text-muted">Petugas:</span> <?= e($purchase['petugas_nama']) ?></div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Item Buku</th>
                        <th class="text-end">Harga Beli</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $totalQty = 0; ?>
                    <?php foreach ($items as $item): ?>
                        <?php $totalQty += (int) $item['qty']; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($item['judul']) ?></div>
                                <?php if (!empty($item['isbn'])): ?>
                                    <div class="small text-muted">ISBN: <?= e($item['isbn']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap"><?= e(format_rupiah($item['harga'])) ?></td>
                            <td class="text-center"><?= (int) $item['qty'] ?></td>
                            <td class="text-end fw-semibold text-nowrap"><?= e(format_rupiah($item['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="border-top">
                        <th colspan="2" class="pt-3">Total (<?= $totalQty ?> buku)</th>
                        <th colspan="2" class="text-end fs-5 text-primary pt-3 text-nowrap">
                            <?= e(format_rupiah($purchase['total'])) ?>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
