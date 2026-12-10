<?php
declare(strict_types=1);

function generate_no_pembelian(PDO $pdo): string
{
    $prefix = 'PB-' . date('Ymd') . '-';
    $stmt = $pdo->prepare(
        'SELECT no_pembelian
         FROM pembelian
         WHERE no_pembelian LIKE :prefix
         ORDER BY no_pembelian DESC
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute(['prefix' => $prefix . '%']);
    $lastCode = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($lastCode) && str_starts_with($lastCode, $prefix)) {
        $suffix = substr($lastCode, strlen($prefix));
        if (ctype_digit($suffix)) {
            $nextSeq = (int) $suffix + 1;
        }
    }

    return sprintf('%s%04d', $prefix, $nextSeq);
}

/**
 * Memproses pencatatan pembelian / stok masuk secara atomik.
 *
 * @param array<int, array{buku_id: mixed, qty: mixed, harga: mixed}> $rawItems
 */
function process_pembelian(PDO $pdo, int $userId, string $supplier, array $rawItems): int
{
    if ($userId <= 0) {
        throw new RuntimeException('Pengguna tidak valid.');
    }

    $supplier = trim($supplier);
    if ($supplier === '') {
        throw new RuntimeException('Nama supplier wajib diisi.');
    }
    if (mb_strlen($supplier) > 100) {
        throw new RuntimeException('Nama supplier maksimal 100 karakter.');
    }

    $itemsByBook = [];
    foreach ($rawItems as $row) {
        if (!is_array($row)) {
            continue;
        }
        $bukuId = (int) ($row['buku_id'] ?? 0);
        $qtyRaw = $row['qty'] ?? 0;
        $hargaRaw = $row['harga'] ?? '';

        if ($bukuId <= 0 || filter_var($qtyRaw, FILTER_VALIDATE_INT) === false || (int) $qtyRaw <= 0) {
            throw new RuntimeException('Buku atau jumlah (qty) pembelian tidak valid.');
        }

        if ($hargaRaw === '' || !is_numeric($hargaRaw) || (float) $hargaRaw <= 0) {
            throw new RuntimeException('Harga beli setiap buku harus lebih besar dari 0.');
        }

        $qty = (int) $qtyRaw;
        $harga = round((float) $hargaRaw, 2);

        if (isset($itemsByBook[$bukuId])) {
            $itemsByBook[$bukuId]['qty'] += $qty;
            $itemsByBook[$bukuId]['harga'] = $harga;
        } else {
            $itemsByBook[$bukuId] = [
                'buku_id' => $bukuId,
                'qty' => $qty,
                'harga' => $harga,
            ];
        }
    }

    if (empty($itemsByBook)) {
        throw new RuntimeException('Daftar buku yang dibeli masih kosong.');
    }

    // Urutkan ID buku secara deterministik untuk menghindari deadlock.
    ksort($itemsByBook);

    $pdo->beginTransaction();
    try {
        $lockStmt = $pdo->prepare(
            'SELECT id, judul FROM buku WHERE id = :id LIMIT 1 FOR UPDATE'
        );

        $lineItems = [];
        $grandTotal = 0.0;

        foreach ($itemsByBook as $bukuId => $item) {
            $lockStmt->execute(['id' => $bukuId]);
            $book = $lockStmt->fetch();

            if (!$book) {
                throw new RuntimeException('Buku dengan ID #' . $bukuId . ' tidak ditemukan.');
            }

            $qty = (int) $item['qty'];
            $harga = (float) $item['harga'];
            $subtotal = round($harga * $qty, 2);
            $grandTotal = round($grandTotal + $subtotal, 2);

            $lineItems[] = [
                'buku_id' => $bukuId,
                'qty' => $qty,
                'harga' => number_format($harga, 2, '.', ''),
                'subtotal' => number_format($subtotal, 2, '.', ''),
            ];
        }

        $noPembelian = generate_no_pembelian($pdo);

        $insHeader = $pdo->prepare(
            'INSERT INTO pembelian (no_pembelian, supplier, total, user_id)
             VALUES (:no_pembelian, :supplier, :total, :user_id)'
        );
        $insHeader->execute([
            'no_pembelian' => $noPembelian,
            'supplier' => $supplier,
            'total' => number_format($grandTotal, 2, '.', ''),
            'user_id' => $userId,
        ]);
        $pembelianId = (int) $pdo->lastInsertId();

        $insDetail = $pdo->prepare(
            'INSERT INTO detail_pembelian (pembelian_id, buku_id, qty, harga, subtotal)
             VALUES (:pembelian_id, :buku_id, :qty, :harga, :subtotal)'
        );
        $updBook = $pdo->prepare(
            'UPDATE buku SET stok = stok + :qty, harga_beli = :harga_beli WHERE id = :id'
        );

        foreach ($lineItems as $item) {
            $insDetail->execute([
                'pembelian_id' => $pembelianId,
                'buku_id' => $item['buku_id'],
                'qty' => $item['qty'],
                'harga' => $item['harga'],
                'subtotal' => $item['subtotal'],
            ]);

            $updBook->execute([
                'qty' => $item['qty'],
                'harga_beli' => $item['harga'],
                'id' => $item['buku_id'],
            ]);
        }

        $pdo->commit();

        return $pembelianId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
