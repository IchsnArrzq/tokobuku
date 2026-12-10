<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('pelanggan.delete');
require_csrf();

$id = (int) ($_POST['id'] ?? 0);

$stmt = db()->prepare('SELECT id, nama FROM pelanggan WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$customer = $stmt->fetch();

if (!$customer) {
    set_flash('warning', 'Pelanggan tidak ditemukan.');
    redirect('modules/pelanggan/index.php');
}

$usedStmt = db()->prepare('SELECT COUNT(*) FROM penjualan WHERE pelanggan_id = :id');
$usedStmt->execute(['id' => $id]);
$usedCount = (int) $usedStmt->fetchColumn();

if ($usedCount > 0) {
    set_flash(
        'danger',
        'Pelanggan "' . $customer['nama'] . '" tidak dapat dihapus karena masih memiliki ' . $usedCount . ' transaksi penjualan.'
    );
    redirect('modules/pelanggan/index.php');
}

try {
    $delStmt = db()->prepare('DELETE FROM pelanggan WHERE id = :id');
    $delStmt->execute(['id' => $id]);
    set_flash('success', 'Pelanggan "' . $customer['nama'] . '" berhasil dihapus.');
} catch (PDOException $e) {
    app_log('Gagal menghapus pelanggan ID ' . $id, $e);
    set_flash(
        'danger',
        'Pelanggan "' . $customer['nama'] . '" tidak dapat dihapus karena masih terkait dengan data transaksi.'
    );
}

redirect('modules/pelanggan/index.php');
