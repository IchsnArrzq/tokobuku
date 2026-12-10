<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('laporan.read');

function csv_safe_text(string $value): string
{
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $value;
    }
    return $value;
}

$defaultDari = date('Y-m-01');
$defaultSampai = date('Y-m-d');

$dari = trim((string) ($_GET['dari'] ?? $defaultDari));
$sampai = trim((string) ($_GET['sampai'] ?? $defaultSampai));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
    $dari = $defaultDari;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
    $sampai = $defaultSampai;
}
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

$rangeStart = $dari . ' 00:00:00';
$rangeEnd = date('Y-m-d 00:00:00', strtotime($sampai . ' +1 day'));

$pdo = db();

$summaryStmt = $pdo->prepare(
    'SELECT COUNT(*) AS jumlah_transaksi, COALESCE(SUM(total), 0) AS total_pendapatan
     FROM penjualan
     WHERE created_at >= :start AND created_at < :end'
);
$summaryStmt->execute(['start' => $rangeStart, 'end' => $rangeEnd]);
$summary = $summaryStmt->fetch() ?: ['jumlah_transaksi' => 0, 'total_pendapatan' => 0];

$qtyStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(dp.qty), 0) AS total_buku_terjual
     FROM detail_penjualan dp
     INNER JOIN penjualan p ON p.id = dp.penjualan_id
     WHERE p.created_at >= :start AND p.created_at < :end'
);
$qtyStmt->execute(['start' => $rangeStart, 'end' => $rangeEnd]);
$totalBukuTerjual = (int) $qtyStmt->fetchColumn();

$baseReportSql =
    'SELECT p.id,
            p.no_faktur,
            p.total,
            p.created_at,
            COALESCE(pl.nama, \'Pelanggan Umum\') AS pelanggan_nama,
            u.nama AS kasir_nama,
            COALESCE(SUM(dp.qty), 0) AS total_qty
     FROM penjualan p
     LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id
     INNER JOIN users u ON u.id = p.user_id
     LEFT JOIN detail_penjualan dp ON dp.penjualan_id = p.id
     WHERE p.created_at >= :start AND p.created_at < :end
     GROUP BY p.id, p.no_faktur, p.total, p.created_at, pl.nama, u.nama
     ORDER BY p.created_at DESC, p.id DESC';

if (($_GET['export'] ?? '') === 'csv') {
    $exportStmt = $pdo->prepare($baseReportSql);
    $exportStmt->execute(['start' => $rangeStart, 'end' => $rangeEnd]);
    $allRows = $exportStmt->fetchAll();

    $filename = 'laporan-penjualan-' . str_replace('-', '', $dari) . '-' . str_replace('-', '', $sampai) . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'wb');
    if ($out !== false) {
        // UTF-8 BOM agar karakter terbaca rapi di Excel.
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['No. Faktur', 'Tanggal', 'Pelanggan', 'Kasir', 'Jumlah Buku', 'Total (Rp)']);

        foreach ($allRows as $row) {
            fputcsv($out, [
                csv_safe_text((string) $row['no_faktur']),
                format_tanggal((string) $row['created_at']),
                csv_safe_text((string) $row['pelanggan_nama']),
                csv_safe_text((string) $row['kasir_nama']),
                (int) $row['total_qty'],
                number_format((float) $row['total'], 2, '.', ''),
            ]);
        }

        fputcsv($out, [
            'TOTAL',
            $dari . ' s/d ' . $sampai,
            '',
            (int) $summary['jumlah_transaksi'] . ' transaksi',
            $totalBukuTerjual,
            number_format((float) $summary['total_pendapatan'], 2, '.', ''),
        ]);

        fclose($out);
    }
    exit;
}

$requestedPage = max(1, (int) ($_GET['page'] ?? 1));
$totalRows = (int) $summary['jumlah_transaksi'];
$pagination = paginate_params($totalRows, 15, $requestedPage);

$listStmt = $pdo->prepare($baseReportSql . ' LIMIT :limit OFFSET :offset');
$listStmt->bindValue(':start', $rangeStart, PDO::PARAM_STR);
$listStmt->bindValue(':end', $rangeEnd, PDO::PARAM_STR);
$listStmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
$listStmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

$exportUrl = base_url('modules/laporan/index.php?' . http_build_query([
    'dari' => $dari,
    'sampai' => $sampai,
    'export' => 'csv',
]));

$pageTitle = 'Laporan Penjualan';
$activeMenu = 'laporan';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Laporan Penjualan</h1>
        <p class="text-muted mb-0">
            Periode <?= e(date('d/m/Y', strtotime($dari))) ?> &ndash; <?= e(date('d/m/Y', strtotime($sampai))) ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <a href="<?= e($exportUrl) ?>" class="btn btn-primary">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" class="btn btn-outline-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<div class="card mb-4 no-print">
    <div class="card-body">
        <form method="get" action="<?= e(base_url('modules/laporan/index.php')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="dari" class="form-label small text-muted mb-1">Dari Tanggal</label>
                <input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari) ?>" required>
            </div>
            <div class="col-md-3">
                <label for="sampai" class="form-label small text-muted mb-1">Sampai Tanggal</label>
                <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai) ?>" required>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-funnel me-1"></i> Tampilkan
                </button>
                <a href="<?= e(base_url('modules/laporan/index.php')) ?>" class="btn btn-outline-secondary">Bulan Ini</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="stat-label">Jumlah Transaksi</div>
                <div class="stat-value mt-2"><?= (int) $summary['jumlah_transaksi'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="stat-label">Total Buku Terjual</div>
                <div class="stat-value mt-2"><?= $totalBukuTerjual ?></div>
                <div class="stat-note mt-1">eksemplar</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="stat-label">Total Pendapatan</div>
                <div class="stat-value mt-2"><?= e(format_rupiah($summary['total_pendapatan'])) ?></div>
            </div>
        </div>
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
                        <?php if (can('penjualan.read')): ?>
                            <th class="text-end no-print" style="width: 110px;">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="<?= can('penjualan.read') ? 8 : 7 ?>" class="text-center text-muted py-4">
                                Belum ada transaksi penjualan pada periode ini.<?php if (can('penjualan.create')): ?> <a href="<?= e(base_url('modules/penjualan/create.php')) ?>" class="fw-semibold text-decoration-none">Buat transaksi pertama.</a><?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $index => $row): ?>
                            <tr>
                                <td><?= $pagination['offset'] + $index + 1 ?></td>
                                <td class="fw-semibold"><code><?= e($row['no_faktur']) ?></code></td>
                                <td class="small text-muted"><?= e(format_tanggal($row['created_at'])) ?></td>
                                <td><?= e($row['pelanggan_nama']) ?></td>
                                <td><?= e($row['kasir_nama']) ?></td>
                                <td class="text-center"><span class="badge text-bg-secondary"><?= (int) $row['total_qty'] ?></span></td>
                                <td class="text-end fw-semibold"><?= e(format_rupiah($row['total'])) ?></td>
                                <?php if (can('penjualan.read')): ?>
                                    <td class="text-end no-print">
                                        <a href="<?= e(base_url('modules/penjualan/detail.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-receipt me-1"></i> Struk
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="no-print">
            <?php
            render_pagination($pagination, 'modules/laporan/index.php', [
                'dari' => $dari,
                'sampai' => $sampai,
            ]);
            ?>
        </div>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
