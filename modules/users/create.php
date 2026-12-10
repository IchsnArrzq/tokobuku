<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('user.create');

$roles = db()->query('SELECT id, nama FROM roles ORDER BY id ASC')->fetchAll();
$errors = [];
$nama = '';
$email = '';
$roleId = 0;

if (is_post()) {
    require_csrf();

    $nama = trim((string) ($_POST['nama'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $roleId = (int) ($_POST['role_id'] ?? 0);

    if ($nama === '') {
        $errors[] = 'Nama wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors[] = 'Nama maksimal 100 karakter.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid.';
    } elseif (mb_strlen($email) > 100) {
        $errors[] = 'Email maksimal 100 karakter.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Kata sandi minimal 8 karakter.';
    }

    $roleCheck = db()->prepare('SELECT COUNT(*) FROM roles WHERE id = :id');
    $roleCheck->execute(['id' => $roleId]);
    if ((int) $roleCheck->fetchColumn() === 0) {
        $errors[] = 'Role tidak valid.';
    }

    if (empty($errors)) {
        $emailCheck = db()->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $emailCheck->execute(['email' => $email]);
        if ((int) $emailCheck->fetchColumn() > 0) {
            $errors[] = 'Email sudah terdaftar.';
        }
    }

    if (empty($errors)) {
        $stmt = db()->prepare(
            'INSERT INTO users (nama, email, password, role_id) VALUES (:nama, :email, :password, :role_id)'
        );
        $stmt->execute([
            'nama' => $nama,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => $roleId,
        ]);

        set_flash('success', 'Pengguna berhasil ditambahkan.');
        redirect('modules/users/index.php');
    }
}

$pageTitle = 'Tambah Pengguna';
$activeMenu = 'users';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Tambah Pengguna</h1>
    <a href="<?= e(base_url('modules/users/index.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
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

        <form method="post" action="<?= e(base_url('modules/users/create.php')) ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="nama" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($email) ?>" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Kata Sandi</label>
                <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                <div class="form-text">Minimal 8 karakter.</div>
            </div>
            <div class="mb-4">
                <label for="role_id" class="form-label">Role</label>
                <select class="form-select" id="role_id" name="role_id" required>
                    <option value="">-- Pilih Role --</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id'] ?>" <?= $roleId === (int) $role['id'] ? 'selected' : '' ?>>
                            <?= e($role['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
        </form>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
