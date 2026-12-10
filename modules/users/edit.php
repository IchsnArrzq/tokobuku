<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('user.update');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT id, nama, email, role_id FROM users WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$userRow = $stmt->fetch();

if (!$userRow) {
    set_flash('danger', 'Pengguna tidak ditemukan.');
    redirect('modules/users/index.php');
}

$isSelf = ($id === (int) ($_SESSION['user']['id'] ?? 0));
$roles = db()->query('SELECT id, nama FROM roles ORDER BY id ASC')->fetchAll();
$errors = [];
$nama = $userRow['nama'];
$email = $userRow['email'];
$roleId = (int) $userRow['role_id'];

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
    if ($password !== '' && strlen($password) < 8) {
        $errors[] = 'Kata sandi baru minimal 8 karakter.';
    }

    $roleCheck = db()->prepare('SELECT COUNT(*) FROM roles WHERE id = :id');
    $roleCheck->execute(['id' => $roleId]);
    if ((int) $roleCheck->fetchColumn() === 0) {
        $errors[] = 'Role tidak valid.';
    } elseif ($isSelf && $roleId !== (int) $userRow['role_id']) {
        $currentPerms = $_SESSION['permissions'] ?? [];
        $newRolePerms = load_user_permissions($roleId);
        if (!empty(array_diff($currentPerms, $newRolePerms))) {
            $errors[] = 'Anda tidak boleh mengubah role diri sendiri ke role yang membuat Anda kehilangan hak akses.';
        }
    }

    if (empty($errors)) {
        $emailCheck = db()->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND id <> :id');
        $emailCheck->execute(['email' => $email, 'id' => $id]);
        if ((int) $emailCheck->fetchColumn() > 0) {
            $errors[] = 'Email sudah digunakan oleh pengguna lain.';
        }
    }

    if (empty($errors)) {
        if ($password !== '') {
            $update = db()->prepare(
                'UPDATE users SET nama = :nama, email = :email, password = :password, role_id = :role_id WHERE id = :id'
            );
            $update->execute([
                'nama' => $nama,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role_id' => $roleId,
                'id' => $id,
            ]);
        } else {
            $update = db()->prepare(
                'UPDATE users SET nama = :nama, email = :email, role_id = :role_id WHERE id = :id'
            );
            $update->execute([
                'nama' => $nama,
                'email' => $email,
                'role_id' => $roleId,
                'id' => $id,
            ]);
        }

        if ($id === (int) ($_SESSION['user']['id'] ?? 0)) {
            refresh_session_permissions(true);
        }

        set_flash('success', 'Data pengguna berhasil diperbarui.');
        redirect('modules/users/index.php');
    }
}

$pageTitle = 'Ubah Pengguna';
$activeMenu = 'users';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Ubah Pengguna</h1>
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

        <?php if ($isSelf): ?>
            <div class="alert alert-info small">
                Anda sedang mengubah akun Anda sendiri. Role tidak dapat diubah ke role yang mengurangi hak akses Anda saat ini.
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(base_url('modules/users/edit.php?id=' . $id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="mb-3">
                <label for="nama" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($email) ?>" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Kata Sandi Baru (Opsional)</label>
                <input type="password" class="form-control" id="password" name="password" minlength="8">
                <div class="form-text">Kosongkan jika tidak ingin mengubah kata sandi.</div>
            </div>
            <div class="mb-4">
                <label for="role_id" class="form-label">Role</label>
                <select class="form-select" id="role_id" name="role_id" required>
                    <?php $currentPerms = $_SESSION['permissions'] ?? []; ?>
                    <?php foreach ($roles as $role): ?>
                        <?php
                        $optId = (int) $role['id'];
                        $downgradeOption = $isSelf
                            && $optId !== (int) $userRow['role_id']
                            && !empty(array_diff($currentPerms, load_user_permissions($optId)));
                        ?>
                        <option value="<?= $optId ?>" <?= $roleId === $optId ? 'selected' : '' ?> <?= $downgradeOption ? 'disabled' : '' ?>>
                            <?= e($role['nama']) ?><?= $downgradeOption ? ' (hak akses lebih sedikit)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
</div>
<?php
require __DIR__ . '/../../includes/footer.php';
