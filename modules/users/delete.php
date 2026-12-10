<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('user.delete');
require_csrf();

$id = (int) ($_POST['id'] ?? 0);

if ($id === (int) ($_SESSION['user']['id'] ?? 0)) {
    set_flash('danger', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
    redirect('modules/users/index.php');
}

try {
    $stmt = db()->prepare('DELETE FROM users WHERE id = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Pengguna berhasil dihapus.');
    } else {
        set_flash('warning', 'Pengguna tidak ditemukan.');
    }
} catch (PDOException $e) {
    app_log('Gagal menghapus pengguna ID ' . $id, $e);
    set_flash('danger', 'Pengguna tidak dapat dihapus karena masih terkait data transaksi.');
}

redirect('modules/users/index.php');
