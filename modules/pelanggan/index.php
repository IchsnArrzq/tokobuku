<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('pelanggan.read');

$q = trim((string) ($_GET['q'] ?? ''));
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));

$whereSql = '';
$params = [];

if ($q !== '') {
    $whereSql = "WHERE (nama LIKE :q_nama ESCAPE '\\\\' OR telepon LIKE :q_telepon ESCAPE '\\\\' OR alamat LIKE :q_alamat ESCAPE '\\\\')";
    $likeVal = '%' . like_escape($q) . '%';
    $params['q_nama'] = $likeVal;
    $params['q_telepon'] = $likeVal;
    $params['q_alamat'] = $likeVal;
}

$countStmt = db()->prepare("SELECT COUNT(*) FROM pelanggan $whereSql");
foreach ($params as $k => $v) {
    $countStmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
}
$countStmt->execute();
$totalRows = (int) $countStmt->fetchColumn();

$pagination = paginate_params($totalRows, 10, $requestedPage);

$sql = "SELECT id, nama, telepon, alamat, created_at
        FROM pelanggan
        $whereSql
        ORDER BY id DESC
        LIMIT :limit OFFSET :offset";

$stmt = db()->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll();

$pageTitle = 'Data Pelanggan';
$activeMenu = 'pelanggan';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Data Pelanggan</h1>
        <p class="text-muted mb-0">Kelola data pelanggan toko buku.</p>
    </div>
    <?php if (can('pelanggan.create')): ?>
        <a href="<?= e(base_url('modules/pelanggan/create.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Pelanggan
        </a>
    <?php endif; ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(base_url('modules/pelanggan/index.php')) ?>" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama, telepon, atau alamat...">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                </div>
            </div>
            <?php if ($q !== ''): ?>
                <div class="col-auto">
                    <a href="<?= e(base_url('modules/pelanggan/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            <?php endif; ?>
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
                        <th>Nama</th>
                        <th>Telepon</th>
                        <th>Alamat</th>
                        <?php if (can_any(['pelanggan.update', 'pelanggan.delete'])): ?>
                            <th class="text-end" style="width: 180px;">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="<?= can_any(['pelanggan.update', 'pelanggan.delete']) ? 5 : 4 ?>" class="text-center text-muted py-4">
                                <?php if ($q !== ''): ?>
                                    Pelanggan tidak ditemukan untuk pencarian "<?= e($q) ?>".
                                <?php else: ?>
                                    Belum ada pelanggan.<?php if (can('pelanggan.create')): ?> <a href="<?= e(base_url('modules/pelanggan/create.php')) ?>" class="fw-semibold text-decoration-none">Tambah pelanggan pertama.</a><?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $index => $row): ?>
                            <tr>
                                <td><?= $pagination['offset'] + $index + 1 ?></td>
                                <td class="fw-semibold"><?= e($row['nama']) ?></td>
                                <td><?= e(($row['telepon'] ?? '') !== '' ? $row['telepon'] : '-') ?></td>
                                <td><?= e(($row['alamat'] ?? '') !== '' ? $row['alamat'] : '-') ?></td>
                                <?php if (can_any(['pelanggan.update', 'pelanggan.delete'])): ?>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <?php if (can('pelanggan.update')): ?>
                                                <a href="<?= e(base_url('modules/pelanggan/edit.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-outline-warning">
                                                    <i class="bi bi-pencil-square me-1"></i> Ubah
                                                </a>
                                            <?php endif; ?>
                                            <?php if (can('pelanggan.delete')): ?>
                                                <form method="post" action="<?= e(base_url('modules/pelanggan/delete.php')) ?>" class="d-inline" data-confirm="Yakin ingin menghapus pelanggan <?= e($row['nama']) ?>?">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash me-1"></i> Hapus
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php render_pagination($pagination, 'modules/pelanggan/index.php', ['q' => $q]); ?>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
