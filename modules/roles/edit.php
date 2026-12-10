<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_matrix.php';

require_permission('role.manage');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT id, nama, deskripsi FROM roles WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$role = $stmt->fetch();

if (!$role) {
    set_flash('danger', 'Role tidak ditemukan.');
    redirect('modules/roles/index.php');
}

$isAdminRole = strcasecmp((string) $role['nama'], 'Admin') === 0;
$matrixData = load_permission_matrix();

$currentStmt = db()->prepare('SELECT permission_id FROM role_permissions WHERE role_id = :role_id');
$currentStmt->execute(['role_id' => $id]);
$selectedIds = array_map('intval', $currentStmt->fetchAll(PDO::FETCH_COLUMN));

$errors = [];
$nama = (string) $role['nama'];
$deskripsi = (string) ($role['deskripsi'] ?? '');

if (is_post()) {
    require_csrf();

    $namaInput = trim((string) ($_POST['nama'] ?? ''));
    $nama = $isAdminRole ? (string) $role['nama'] : $namaInput;
    $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
    $rawSelected = $_POST['permissions'] ?? [];
    $selectedIds = extract_selected_permission_ids($rawSelected, $matrixData, $isAdminRole);

    if (!$isAdminRole) {
        if ($nama === '') {
            $errors[] = 'Nama role wajib diisi.';
        } elseif (mb_strlen($nama) > 50) {
            $errors[] = 'Nama role maksimal 50 karakter.';
        }
    }

    if (mb_strlen($deskripsi) > 255) {
        $errors[] = 'Deskripsi maksimal 255 karakter.';
    }

    if (empty($errors) && !$isAdminRole) {
        $checkStmt = db()->prepare('SELECT COUNT(*) FROM roles WHERE nama = :nama AND id <> :id');
        $checkStmt->execute(['nama' => $nama, 'id' => $id]);
        if ((int) $checkStmt->fetchColumn() > 0) {
            $errors[] = 'Nama role sudah digunakan oleh role lain.';
        }
    }

    if (empty($errors)) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $updStmt = $pdo->prepare('UPDATE roles SET nama = :nama, deskripsi = :deskripsi WHERE id = :id');
            $updStmt->execute([
                'nama' => $nama,
                'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
                'id' => $id,
            ]);

            sync_role_permissions($pdo, $id, $selectedIds);

            $pdo->commit();
            if ($id === (int) ($_SESSION['user']['role_id'] ?? 0)) {
                refresh_session_permissions(true);
            }
            set_flash('success', 'Role dan hak akses untuk "' . $nama . '" berhasil diperbarui.');
            redirect('modules/roles/index.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            app_log('Gagal memperbarui role ID ' . $id, $e);
            $errors[] = 'Gagal memperbarui role dan hak akses.';
        }
    }
}

$pageTitle = 'Ubah Role & Hak Akses';
$activeMenu = 'roles';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Ubah Role &amp; Hak Akses: <?= e($role['nama']) ?></h1>
        <p class="text-muted mb-0">Perbarui detail role dan matriks hak akses per modul.</p>
    </div>
    <a href="<?= e(base_url('modules/roles/index.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($isAdminRole): ?>
            <div class="alert alert-info small">
                Role <strong>Admin</strong> dilindungi sistem: nama role tetap <code>Admin</code> dan hak akses <code>role.manage</code> tidak dapat dicabut.
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(base_url('modules/roles/edit.php?id=' . $id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="row g-3 mb-4">
                <div class="col-md-5">
                    <label for="nama" class="form-label">Nama Role</label>
                    <input type="text" class="form-control" id="nama" name="nama" maxlength="50" value="<?= e($nama) ?>" <?= $isAdminRole ? 'readonly' : 'required' ?>>
                </div>
                <div class="col-md-7">
                    <label for="deskripsi" class="form-label">Deskripsi</label>
                    <input type="text" class="form-control" id="deskripsi" name="deskripsi" maxlength="255" value="<?= e($deskripsi) ?>">
                </div>
            </div>

            <div class="mb-4">
                <?php render_permission_matrix($matrixData, $selectedIds, $isAdminRole); ?>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Perubahan
            </button>
        </form>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
