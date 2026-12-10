<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_matrix.php';

require_permission('role.manage');

$matrixData = load_permission_matrix();
$errors = [];
$nama = '';
$deskripsi = '';
$selectedIds = [];

if (is_post()) {
    require_csrf();

    $nama = trim((string) ($_POST['nama'] ?? ''));
    $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
    $selectedIds = extract_selected_permission_ids($_POST['permissions'] ?? [], $matrixData, false);

    if ($nama === '') {
        $errors[] = 'Nama role wajib diisi.';
    } elseif (mb_strlen($nama) > 50) {
        $errors[] = 'Nama role maksimal 50 karakter.';
    }

    if (mb_strlen($deskripsi) > 255) {
        $errors[] = 'Deskripsi maksimal 255 karakter.';
    }

    if (empty($errors)) {
        $checkStmt = db()->prepare('SELECT COUNT(*) FROM roles WHERE nama = :nama');
        $checkStmt->execute(['nama' => $nama]);
        if ((int) $checkStmt->fetchColumn() > 0) {
            $errors[] = 'Nama role sudah digunakan.';
        }
    }

    if (empty($errors)) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $insRole = $pdo->prepare('INSERT INTO roles (nama, deskripsi) VALUES (:nama, :deskripsi)');
            $insRole->execute([
                'nama' => $nama,
                'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
            ]);
            $newRoleId = (int) $pdo->lastInsertId();

            sync_role_permissions($pdo, $newRoleId, $selectedIds);

            $pdo->commit();
            set_flash('success', 'Role "' . $nama . '" berhasil ditambahkan.');
            redirect('modules/roles/index.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            app_log('Gagal menyimpan role baru', $e);
            $errors[] = 'Gagal menyimpan role baru.';
        }
    }
}

$pageTitle = 'Tambah Role';
$activeMenu = 'roles';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Tambah Role</h1>
        <p class="text-muted mb-0">Buat role baru dan tentukan hak aksesnya.</p>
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

        <form method="post" action="<?= e(base_url('modules/roles/create.php')) ?>">
            <?= csrf_field() ?>
            <div class="row g-3 mb-4">
                <div class="col-md-5">
                    <label for="nama" class="form-label">Nama Role</label>
                    <input type="text" class="form-control" id="nama" name="nama" maxlength="50" value="<?= e($nama) ?>" required>
                </div>
                <div class="col-md-7">
                    <label for="deskripsi" class="form-label">Deskripsi</label>
                    <input type="text" class="form-control" id="deskripsi" name="deskripsi" maxlength="255" value="<?= e($deskripsi) ?>">
                </div>
            </div>

            <div class="mb-4">
                <?php render_permission_matrix($matrixData, $selectedIds, false); ?>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Role
            </button>
        </form>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
