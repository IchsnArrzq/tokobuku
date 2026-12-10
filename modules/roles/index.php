<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('role.manage');

$roles = db()->query(
    'SELECT r.id,
            r.nama,
            r.deskripsi,
            COUNT(DISTINCT rp.permission_id) AS jumlah_izin,
            COUNT(DISTINCT u.id) AS jumlah_user
     FROM roles r
     LEFT JOIN role_permissions rp ON rp.role_id = r.id
     LEFT JOIN users u ON u.role_id = r.id
     GROUP BY r.id, r.nama, r.deskripsi
     ORDER BY r.id ASC'
)->fetchAll();

$pageTitle = 'Manajemen Role & Hak Akses';
$activeMenu = 'roles';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Manajemen Role &amp; Hak Akses</h1>
        <p class="text-muted mb-0">Kelola role pengguna serta matriks hak akses per modul.</p>
    </div>
    <?php if (can('role.manage')): ?>
        <a href="<?= e(base_url('modules/roles/create.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Role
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
                        <th>Nama Role</th>
                        <th>Deskripsi</th>
                        <th>Jumlah Pengguna</th>
                        <th>Jumlah Hak Akses</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($roles)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada role.<?php if (can('role.manage')): ?> <a href="<?= e(base_url('modules/roles/create.php')) ?>" class="fw-semibold text-decoration-none">Tambah role pertama.</a><?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($roles as $index => $role): ?>
                            <?php
                            $isAdminRole = strcasecmp((string) $role['nama'], 'Admin') === 0;
                            $userCount = (int) $role['jumlah_user'];
                            $canDelete = !$isAdminRole && $userCount === 0;
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="fw-semibold">
                                    <?= e($role['nama']) ?>
                                    <?php if ($isAdminRole): ?>
                                        <span class="badge text-bg-dark ms-1">Sistem</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($role['deskripsi'] !== null && $role['deskripsi'] !== '' ? $role['deskripsi'] : '-') ?></td>
                                <td>
                                    <span class="badge text-bg-secondary"><?= $userCount ?> pengguna</span>
                                </td>
                                <td>
                                    <span class="badge text-bg-info"><?= (int) $role['jumlah_izin'] ?> izin</span>
                                </td>
                                <td class="text-end">
                                    <?php if (can('role.manage')): ?>
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= e(base_url('modules/roles/edit.php?id=' . (int) $role['id'])) ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil-square me-1"></i> Ubah &amp; Hak Akses
                                            </a>
                                            <?php if ($canDelete): ?>
                                                <form method="post" action="<?= e(base_url('modules/roles/delete.php')) ?>" class="d-inline" data-confirm="Yakin ingin menghapus role <?= e($role['nama']) ?>?">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= (int) $role['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash me-1"></i> Hapus
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="<?= $isAdminRole ? 'Role Admin tidak dapat dihapus' : 'Role masih digunakan oleh pengguna' ?>">
                                                    <i class="bi bi-trash me-1"></i> Hapus
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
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
