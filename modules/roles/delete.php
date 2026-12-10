<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('role.manage');
require_csrf();

$id = (int) ($_POST['id'] ?? 0);

$stmt = db()->prepare('SELECT id, nama FROM roles WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$role = $stmt->fetch();

if (!$role) {
    set_flash('danger', 'Role tidak ditemukan.');
    redirect('modules/roles/index.php');
}

if (strcasecmp((string) $role['nama'], 'Admin') === 0) {
    set_flash('danger', 'Role Admin tidak dapat dihapus.');
    redirect('modules/roles/index.php');
}

$userCountStmt = db()->prepare('SELECT COUNT(*) FROM users WHERE role_id = :role_id');
$userCountStmt->execute(['role_id' => $id]);
$userCount = (int) $userCountStmt->fetchColumn();

if ($userCount > 0) {
    set_flash('danger', 'Role "' . $role['nama'] . '" tidak dapat dihapus karena masih dipakai oleh ' . $userCount . ' pengguna.');
    redirect('modules/roles/index.php');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $delPerms = $pdo->prepare('DELETE FROM role_permissions WHERE role_id = :role_id');
    $delPerms->execute(['role_id' => $id]);

    $delRole = $pdo->prepare('DELETE FROM roles WHERE id = :id');
    $delRole->execute(['id' => $id]);

    $pdo->commit();
    set_flash('success', 'Role "' . $role['nama'] . '" berhasil dihapus.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('Gagal menghapus role ID ' . $id, $e);
    set_flash('danger', 'Gagal menghapus role.');
}

redirect('modules/roles/index.php');
