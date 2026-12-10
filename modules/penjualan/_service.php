<?php
declare(strict_types=1);

function generate_no_faktur(PDO $pdo): string
{
    $prefix = 'INV-' . date('Ymd') . '-';
    $stmt = $pdo->prepare(
        'SELECT no_faktur
         FROM penjualan
         WHERE no_faktur LIKE :prefix
         ORDER BY no_faktur DESC
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute(['prefix' => $prefix . '%']);
    $lastFaktur = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($lastFaktur) && str_starts_with($lastFaktur, $prefix)) {
        $suffix = substr($lastFaktur, strlen($prefix));
        if (ctype_digit($suffix)) {
            $nextSeq = (int) $suffix + 1;
        }
    }

    return sprintf('%s%04d', $prefix, $nextSeq);
}

/**
 * Memproses transaksi penjualan secara atomik.
 *
 * @param array<int, array{buku_id: mixed, qty: mixed}> $rawItems
 */
function process_penjualan_sale(PDO $pdo, int $userId, ?int $pelangganId, array $rawItems): int
{
    if ($userId <= 0) {
        throw new RuntimeException('Pengguna kasir tidak valid.');
    }

    $qtyByBook = [];
    foreach ($rawItems as $row) {
        if (!is_array($row)) {
            continue;
        }
        $bukuId = (int) ($row['buku_id'] ?? 0);
        $qty = (int) ($row['qty'] ?? 0);

        if ($bukuId <= 0 || $qty <= 0) {
            throw new RuntimeException('Data item atau jumlah beli tidak valid.');
        }

        $qtyByBook[$bukuId] = ($qtyByBook[$bukuId] ?? 0) + $qty;
    }

    if (empty($qtyByBook)) {
        throw new RuntimeException('Keranjang belanja masih kosong.');
    }

    if ($pelangganId !== null) {
        $custStmt = $pdo->prepare('SELECT COUNT(*) FROM pelanggan WHERE id = :id');
        $custStmt->execute(['id' => $pelangganId]);
        if ((int) $custStmt->fetchColumn() === 0) {
            throw new RuntimeException('Pelanggan yang dipilih tidak ditemukan.');
        }
    }

    // Urutkan ID buku secara deterministik untuk mencegah deadlock saat row locking.
    ksort($qtyByBook);

    $pdo->beginTransaction();
    try {
        $lockStmt = $pdo->prepare(
            'SELECT id, judul, harga_jual, stok
             FROM buku
             WHERE id = :id
             LIMIT 1
             FOR UPDATE'
        );

        $lineItems = [];
        $grandTotal = 0.0;

        foreach ($qtyByBook as $bukuId => $qty) {
            $lockStmt->execute(['id' => $bukuId]);
            $book = $lockStmt->fetch();

            if (!$book) {
                throw new RuntimeException('Buku dengan ID #' . $bukuId . ' tidak ditemukan.');
            }

            $stokTersedia = (int) $book['stok'];
            if ($stokTersedia < $qty) {
                throw new RuntimeException(
                    'Stok buku "' . $book['judul'] . '" tidak mencukupi (tersedia: ' . $stokTersedia . ', diminta: ' . $qty . ').'
                );
            }

            // Harga dan subtotal selalu dihitung dari database, bukan dari input browser.
            $harga = round((float) $book['harga_jual'], 2);
            if ($harga <= 0) {
                throw new RuntimeException('Harga jual buku "' . $book['judul'] . '" tidak valid.');
            }

            $subtotal = round($harga * $qty, 2);
            $grandTotal = round($grandTotal + $subtotal, 2);

            $lineItems[] = [
                'buku_id' => $bukuId,
                'qty' => $qty,
                'harga' => number_format($harga, 2, '.', ''),
                'subtotal' => number_format($subtotal, 2, '.', ''),
            ];
        }

        $noFaktur = generate_no_faktur($pdo);

        $insHeader = $pdo->prepare(
            'INSERT INTO penjualan (no_faktur, pelanggan_id, total, user_id)
             VALUES (:no_faktur, :pelanggan_id, :total, :user_id)'
        );
        $insHeader->execute([
            'no_faktur' => $noFaktur,
            'pelanggan_id' => $pelangganId,
            'total' => number_format($grandTotal, 2, '.', ''),
            'user_id' => $userId,
        ]);
        $penjualanId = (int) $pdo->lastInsertId();

        $insDetail = $pdo->prepare(
            'INSERT INTO detail_penjualan (penjualan_id, buku_id, qty, harga, subtotal)
             VALUES (:penjualan_id, :buku_id, :qty, :harga, :subtotal)'
        );
        $updStok = $pdo->prepare(
            'UPDATE buku SET stok = stok - :qty WHERE id = :id'
        );

        foreach ($lineItems as $item) {
            $insDetail->execute([
                'penjualan_id' => $penjualanId,
                'buku_id' => $item['buku_id'],
                'qty' => $item['qty'],
                'harga' => $item['harga'],
                'subtotal' => $item['subtotal'],
            ]);

            $updStok->execute([
                'qty' => $item['qty'],
                'id' => $item['buku_id'],
            ]);
        }

        $pdo->commit();

        return $penjualanId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
