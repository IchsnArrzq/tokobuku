<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('user.read');

$stmt = db()->query(
    'SELECT u.id, u.nama, u.email, u.created_at, r.nama AS role_nama
     FROM users u
     INNER JOIN roles r ON r.id = u.role_id
     ORDER BY u.id ASC'
);
$users = $stmt->fetchAll();

$pageTitle = 'Manajemen User';
$activeMenu = 'users';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Manajemen User</h1>
        <p class="text-muted mb-0">Kelola akun pengguna dan role akses sistem.</p>
    </div>
    <?php if (can('user.create')): ?>
        <a href="<?= e(base_url('modules/users/create.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah User
        </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Dibuat</th>
                        <?php if (can_any(['user.update', 'user.delete'])): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="<?= can_any(['user.update', 'user.delete']) ? 6 : 5 ?>" class="text-center text-muted py-4">
                                Belum ada user.<?php if (can('user.create')): ?> <a href="<?= e(base_url('modules/users/create.php')) ?>" class="fw-semibold text-decoration-none">Tambah user pertama.</a><?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $index => $row): ?>
                            <?php $isSelf = (int) $row['id'] === (int) ($_SESSION['user']['id'] ?? 0); ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="fw-semibold">
                                    <?= e($row['nama']) ?>
                                    <?php if ($isSelf): ?>
                                        <span class="badge text-bg-primary ms-1">Anda</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($row['email']) ?></td>
                                <td><span class="badge text-bg-secondary"><?= e($row['role_nama']) ?></span></td>
                                <td class="small text-muted"><?= e(format_tanggal($row['created_at'])) ?></td>
                                <?php if (can_any(['user.update', 'user.delete'])): ?>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <?php if (can('user.update')): ?>
                                                <a href="<?= e(base_url('modules/users/edit.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-outline-warning">
                                                    <i class="bi bi-pencil-square me-1"></i> Ubah
                                                </a>
                                            <?php endif; ?>
                                            <?php if (can('user.delete')): ?>
                                                <?php if (!$isSelf): ?>
                                                    <form method="post" action="<?= e(base_url('modules/users/delete.php')) ?>" class="d-inline" data-confirm="Yakin ingin menghapus pengguna <?= e($row['nama']) ?>?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="bi bi-trash me-1"></i> Hapus
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Anda tidak dapat menghapus akun Anda sendiri">
                                                        <i class="bi bi-trash me-1"></i> Hapus
                                                    </button>
                                                <?php endif; ?>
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
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
