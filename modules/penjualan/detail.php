<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('penjualan.read');

$id = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare(
    'SELECT p.id,
            p.no_faktur,
            p.total,
            p.created_at,
            pl.nama AS pelanggan_nama,
            pl.telepon AS pelanggan_telepon,
            u.nama AS kasir_nama
     FROM penjualan p
     LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
     INNER JOIN users u ON u.id = p.user_id
     WHERE p.id = :id
     LIMIT 1'
);
$stmt->execute(['id' => $id]);
$sale = $stmt->fetch();

if (!$sale) {
    set_flash('danger', 'Transaksi penjualan tidak ditemukan.');
    redirect('modules/penjualan/index.php');
}

$detailStmt = db()->prepare(
    'SELECT dp.qty, dp.harga, dp.subtotal, b.judul, b.isbn
     FROM detail_penjualan dp
     INNER JOIN buku b ON b.id = dp.buku_id
     WHERE dp.penjualan_id = :penjualan_id
     ORDER BY dp.id ASC'
);
$detailStmt->execute(['penjualan_id' => $id]);
$items = $detailStmt->fetchAll();

$pageTitle = 'Struk Penjualan ' . $sale['no_faktur'];
$activeMenu = 'penjualan';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
    <div>
        <h1 class="h3 mb-1">Struk Penjualan</h1>
        <p class="text-muted mb-0">Faktur <code><?= e($sale['no_faktur']) ?></code></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('modules/penjualan/index.php')) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Riwayat
        </a>
        <?php if (can('penjualan.create')): ?>
            <a href="<?= e(base_url('modules/penjualan/create.php')) ?>" class="btn btn-outline-primary">
                <i class="bi bi-cart-plus me-1"></i> Transaksi Baru
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Struk
        </button>
    </div>
</div>

<div class="card shadow-sm border-0 receipt-card">
    <div class="card-body p-3 p-sm-4">
        <div class="text-center border-bottom pb-3 mb-3">
            <h2 class="h4 fw-bold mb-1"><?= e(APP_NAME) ?></h2>
            <p class="text-muted small mb-0">Struk Bukti Pembelian</p>
        </div>

        <div class="row g-2 small mb-4">
            <div class="col-sm-6">
                <div><span class="text-muted">No. Faktur:</span> <strong><?= e($sale['no_faktur']) ?></strong></div>
                <div><span class="text-muted">Tanggal:</span> <?= e(format_tanggal($sale['created_at'])) ?></div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div><span class="text-muted">Kasir:</span> <?= e($sale['kasir_nama']) ?></div>
                <div>
                    <span class="text-muted">Pelanggan:</span>
                    <?= e($sale['pelanggan_nama'] ?? 'Pelanggan Umum') ?>
                    <?php if (!empty($sale['pelanggan_telepon'])): ?>
                        (<?= e($sale['pelanggan_telepon']) ?>)
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Item Buku</th>
                        <th class="text-end">Harga</th>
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
                            <?= e(format_rupiah($sale['total'])) ?>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="text-center text-muted small border-top mt-4 pt-3">
            Terima kasih telah berbelanja di <?= e(APP_NAME) ?>.
        </div>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
