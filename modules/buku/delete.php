<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';

require_permission('buku.delete');
require_csrf();

$id = (int) ($_POST['id'] ?? 0);

$stmt = db()->prepare('SELECT id, judul FROM buku WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$book = $stmt->fetch();

if (!$book) {
    set_flash('warning', 'Buku tidak ditemukan.');
    redirect('modules/buku/index.php');
}

$saleStmt = db()->prepare('SELECT COUNT(*) FROM detail_penjualan WHERE buku_id = :id');
$saleStmt->execute(['id' => $id]);
$saleCount = (int) $saleStmt->fetchColumn();

$purchaseStmt = db()->prepare('SELECT COUNT(*) FROM detail_pembelian WHERE buku_id = :id');
$purchaseStmt->execute(['id' => $id]);
$purchaseCount = (int) $purchaseStmt->fetchColumn();

if ($saleCount > 0 || $purchaseCount > 0) {
    set_flash(
        'danger',
        'Buku "' . $book['judul'] . '" tidak dapat dihapus karena masih tercatat pada riwayat transaksi penjualan/pembelian.'
    );
    redirect('modules/buku/index.php');
}

try {
    $delStmt = db()->prepare('DELETE FROM buku WHERE id = :id');
    $delStmt->execute(['id' => $id]);
    set_flash('success', 'Buku "' . $book['judul'] . '" berhasil dihapus.');
} catch (PDOException $e) {
    app_log('Gagal menghapus buku ID ' . $id, $e);
    set_flash(
        'danger',
        'Buku "' . $book['judul'] . '" tidak dapat dihapus karena masih terkait dengan data transaksi.'
    );
}

redirect('modules/buku/index.php');
