<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('buku.read');

$q = trim((string) ($_GET['q'] ?? ''));
$kategoriFilter = (int) ($_GET['kategori_id'] ?? 0);
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));

$categories = db()->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll();

$conditions = [];
$params = [];

if ($q !== '') {
    $conditions[] = "(b.judul LIKE :q_judul ESCAPE '\\\\' OR b.isbn LIKE :q_isbn ESCAPE '\\\\' OR pn.nama LIKE :q_penulis ESCAPE '\\\\')";
    $likeVal = '%' . like_escape($q) . '%';
    $params['q_judul'] = $likeVal;
    $params['q_isbn'] = $likeVal;
    $params['q_penulis'] = $likeVal;
}

if ($kategoriFilter > 0) {
    $conditions[] = 'b.kategori_id = :kategori_id';
    $params['kategori_id'] = $kategoriFilter;
}

$whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$countSql = "SELECT COUNT(*)
             FROM buku b
             LEFT JOIN penulis pn ON pn.id = b.penulis_id
             $whereSql";
$countStmt = db()->prepare($countSql);
foreach ($params as $k => $v) {
    $countStmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$countStmt->execute();
$totalRows = (int) $countStmt->fetchColumn();

$pagination = paginate_params($totalRows, 10, $requestedPage);

$listSql = "SELECT b.id,
                   b.isbn,
                   b.judul,
                   b.tahun_terbit,
                   b.harga_jual,
                   b.stok,
                   k.nama AS kategori_nama,
                   pn.nama AS penulis_nama,
                   pb.nama AS penerbit_nama
            FROM buku b
            LEFT JOIN kategori k ON k.id = b.kategori_id
            LEFT JOIN penulis pn ON pn.id = b.penulis_id
            LEFT JOIN penerbit pb ON pb.id = b.penerbit_id
            $whereSql
            ORDER BY b.id DESC
            LIMIT :limit OFFSET :offset";

$stmt = db()->prepare($listSql);
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$books = $stmt->fetchAll();

$pageTitle = 'Data Buku';
$activeMenu = 'buku';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Data Buku</h1>
        <p class="text-muted mb-0">Kelola katalog buku, harga jual, dan ketersediaan stok.</p>
    </div>
    <?php if (can('buku.create')): ?>
        <a href="<?= e(base_url('modules/buku/create.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Buku
        </a>
    <?php endif; ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(base_url('modules/buku/index.php')) ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small text-muted mb-1">Pencarian</label>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Cari judul, ISBN, atau penulis...">
            </div>
            <div class="col-md-4">
                <label for="kategori_id" class="form-label small text-muted mb-1">Filter Kategori</label>
                <select class="form-select" id="kategori_id" name="kategori_id">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $kategoriFilter === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-search me-1"></i> Terapkan
                </button>
                <?php if ($q !== '' || $kategoriFilter > 0): ?>
                    <a href="<?= e(base_url('modules/buku/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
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
                        <th>Judul</th>
                        <th>Penulis</th>
                        <th>Kategori</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-center">Stok</th>
                        <?php if (can_any(['buku.update', 'buku.delete'])): ?>
                            <th class="text-end" style="width: 180px;">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr>
                            <td colspan="<?= can_any(['buku.update', 'buku.delete']) ? 7 : 6 ?>" class="text-center text-muted py-4">
                                <?php if ($q !== '' || $kategoriFilter > 0): ?>
                                    Buku tidak ditemukan sesuai filter yang dipilih.
                                <?php else: ?>
                                    Belum ada buku.<?php if (can('buku.create')): ?> <a href="<?= e(base_url('modules/buku/create.php')) ?>" class="fw-semibold text-decoration-none">Tambah buku pertama.</a><?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($books as $index => $book): ?>
                            <?php $stok = (int) $book['stok']; ?>
                            <tr>
                                <td><?= $pagination['offset'] + $index + 1 ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($book['judul']) ?></div>
                                    <div class="small text-muted">
                                        <?php if (!empty($book['isbn'])): ?>
                                            ISBN: <?= e($book['isbn']) ?>
                                        <?php endif; ?>
                                        <?php if (!empty($book['penerbit_nama'])): ?>
                                            <?= !empty($book['isbn']) ? ' &bull; ' : '' ?><?= e($book['penerbit_nama']) ?>
                                        <?php endif; ?>
                                        <?php if (!empty($book['tahun_terbit'])): ?>
                                            (<?= e($book['tahun_terbit']) ?>)
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?= e($book['penulis_nama'] ?? '-') ?></td>
                                <td>
                                    <?php if (!empty($book['kategori_nama'])): ?>
                                        <span class="badge text-bg-light border text-dark"><?= e($book['kategori_nama']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-semibold"><?= e(format_rupiah($book['harga_jual'])) ?></td>
                                <td class="text-center">
                                    <?php if ($stok === 0): ?>
                                        <span class="badge text-bg-danger">Habis (0)</span>
                                    <?php elseif ($stok <= 5): ?>
                                        <span class="badge text-bg-warning"><?= $stok ?></span>
                                    <?php else: ?>
                                        <span class="badge text-bg-success"><?= $stok ?></span>
                                    <?php endif; ?>
                                </td>
                                <?php if (can_any(['buku.update', 'buku.delete'])): ?>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <?php if (can('buku.update')): ?>
                                                <a href="<?= e(base_url('modules/buku/edit.php?id=' . (int) $book['id'])) ?>" class="btn btn-sm btn-outline-warning">
                                                    <i class="bi bi-pencil-square me-1"></i> Ubah
                                                </a>
                                            <?php endif; ?>
                                            <?php if (can('buku.delete')): ?>
                                                <form method="post" action="<?= e(base_url('modules/buku/delete.php')) ?>" class="d-inline" data-confirm="Yakin ingin menghapus buku <?= e($book['judul']) ?>?">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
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

        <?php
        render_pagination($pagination, 'modules/buku/index.php', [
            'q' => $q,
            'kategori_id' => $kategoriFilter > 0 ? $kategoriFilter : '',
        ]);
        ?>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
