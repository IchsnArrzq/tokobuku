<?php
declare(strict_types=1);

function load_buku_dropdowns(): array
{
    return [
        'kategori' => db()->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll(),
        'penulis' => db()->query('SELECT id, nama FROM penulis ORDER BY nama ASC')->fetchAll(),
        'penerbit' => db()->query('SELECT id, nama, kota FROM penerbit ORDER BY nama ASC')->fetchAll(),
    ];
}

function buku_fk_exists(string $table, int $id): bool
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM $table WHERE id = :id");
    $stmt->execute(['id' => $id]);
    return (int) $stmt->fetchColumn() > 0;
}

function buku_save_page(bool $isEdit): void
{
    require_permission($isEdit ? 'buku.update' : 'buku.create');

    $dropdowns = load_buku_dropdowns();
    $id = 0;

    $data = [
        'isbn' => '',
        'judul' => '',
        'kategori_id' => '',
        'penulis_id' => '',
        'penerbit_id' => '',
        'tahun_terbit' => '',
        'harga_beli' => '0',
        'harga_jual' => '',
        'stok' => '0',
    ];

    if ($isEdit) {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $stmt = db()->prepare(
            'SELECT id, isbn, judul, kategori_id, penulis_id, penerbit_id, tahun_terbit, harga_beli, harga_jual, stok
             FROM buku WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            set_flash('danger', 'Buku tidak ditemukan.');
            redirect('modules/buku/index.php');
        }

        $data = [
            'isbn' => (string) ($row['isbn'] ?? ''),
            'judul' => (string) $row['judul'],
            'kategori_id' => $row['kategori_id'] !== null ? (string) $row['kategori_id'] : '',
            'penulis_id' => $row['penulis_id'] !== null ? (string) $row['penulis_id'] : '',
            'penerbit_id' => $row['penerbit_id'] !== null ? (string) $row['penerbit_id'] : '',
            'tahun_terbit' => $row['tahun_terbit'] !== null ? (string) $row['tahun_terbit'] : '',
            'harga_beli' => (string) (float) $row['harga_beli'],
            'harga_jual' => (string) (float) $row['harga_jual'],
            'stok' => (string) (int) $row['stok'],
        ];
    }

    $errors = [];

    if (is_post()) {
        require_csrf();

        $data['isbn'] = trim((string) ($_POST['isbn'] ?? ''));
        $data['judul'] = trim((string) ($_POST['judul'] ?? ''));
        $data['kategori_id'] = trim((string) ($_POST['kategori_id'] ?? ''));
        $data['penulis_id'] = trim((string) ($_POST['penulis_id'] ?? ''));
        $data['penerbit_id'] = trim((string) ($_POST['penerbit_id'] ?? ''));
        $data['tahun_terbit'] = trim((string) ($_POST['tahun_terbit'] ?? ''));
        $data['harga_beli'] = trim((string) ($_POST['harga_beli'] ?? '0'));
        $data['harga_jual'] = trim((string) ($_POST['harga_jual'] ?? ''));
        $data['stok'] = trim((string) ($_POST['stok'] ?? '0'));

        if ($data['judul'] === '') {
            $errors[] = 'Judul buku wajib diisi.';
        } elseif (mb_strlen($data['judul']) > 200) {
            $errors[] = 'Judul buku maksimal 200 karakter.';
        }

        if ($data['isbn'] !== '') {
            if (mb_strlen($data['isbn']) > 30) {
                $errors[] = 'ISBN maksimal 30 karakter.';
            } else {
                if ($isEdit) {
                    $isbnStmt = db()->prepare('SELECT COUNT(*) FROM buku WHERE isbn = :isbn AND id <> :id');
                    $isbnStmt->execute(['isbn' => $data['isbn'], 'id' => $id]);
                } else {
                    $isbnStmt = db()->prepare('SELECT COUNT(*) FROM buku WHERE isbn = :isbn');
                    $isbnStmt->execute(['isbn' => $data['isbn']]);
                }
                if ((int) $isbnStmt->fetchColumn() > 0) {
                    $errors[] = 'ISBN sudah terdaftar pada buku lain.';
                }
            }
        }

        $kategoriId = $data['kategori_id'] !== '' ? (int) $data['kategori_id'] : null;
        if ($kategoriId !== null && ($kategoriId <= 0 || !buku_fk_exists('kategori', $kategoriId))) {
            $errors[] = 'Kategori yang dipilih tidak valid.';
        }

        $penulisId = $data['penulis_id'] !== '' ? (int) $data['penulis_id'] : null;
        if ($penulisId !== null && ($penulisId <= 0 || !buku_fk_exists('penulis', $penulisId))) {
            $errors[] = 'Penulis yang dipilih tidak valid.';
        }

        $penerbitId = $data['penerbit_id'] !== '' ? (int) $data['penerbit_id'] : null;
        if ($penerbitId !== null && ($penerbitId <= 0 || !buku_fk_exists('penerbit', $penerbitId))) {
            $errors[] = 'Penerbit yang dipilih tidak valid.';
        }

        $tahunTerbit = null;
        if ($data['tahun_terbit'] !== '') {
            if (!ctype_digit($data['tahun_terbit']) || (int) $data['tahun_terbit'] < 1901 || (int) $data['tahun_terbit'] > 2155) {
                $errors[] = 'Tahun terbit harus berupa angka 4 digit antara 1901 dan 2155.';
            } else {
                $tahunTerbit = (int) $data['tahun_terbit'];
            }
        }

        $hargaBeli = $data['harga_beli'] === '' ? '0' : $data['harga_beli'];
        if (!is_numeric($hargaBeli) || (float) $hargaBeli < 0) {
            $errors[] = 'Harga beli harus berupa angka 0 atau lebih.';
        }

        if ($data['harga_jual'] === '' || !is_numeric($data['harga_jual']) || (float) $data['harga_jual'] <= 0) {
            $errors[] = 'Harga jual wajib diisi dan harus lebih besar dari 0.';
        }

        if ($data['stok'] === '' || filter_var($data['stok'], FILTER_VALIDATE_INT) === false || (int) $data['stok'] < 0) {
            $errors[] = 'Stok harus berupa bilangan bulat 0 atau lebih.';
        }

        if (empty($errors)) {
            $params = [
                'isbn' => $data['isbn'] !== '' ? $data['isbn'] : null,
                'judul' => $data['judul'],
                'kategori_id' => $kategoriId,
                'penulis_id' => $penulisId,
                'penerbit_id' => $penerbitId,
                'tahun_terbit' => $tahunTerbit,
                'harga_beli' => number_format((float) $hargaBeli, 2, '.', ''),
                'harga_jual' => number_format((float) $data['harga_jual'], 2, '.', ''),
                'stok' => (int) $data['stok'],
            ];

            if ($isEdit) {
                $params['id'] = $id;
                $sql = 'UPDATE buku
                        SET isbn = :isbn,
                            judul = :judul,
                            kategori_id = :kategori_id,
                            penulis_id = :penulis_id,
                            penerbit_id = :penerbit_id,
                            tahun_terbit = :tahun_terbit,
                            harga_beli = :harga_beli,
                            harga_jual = :harga_jual,
                            stok = :stok
                        WHERE id = :id';
                db()->prepare($sql)->execute($params);
                set_flash('success', 'Data buku berhasil diperbarui.');
            } else {
                $sql = 'INSERT INTO buku (isbn, judul, kategori_id, penulis_id, penerbit_id, tahun_terbit, harga_beli, harga_jual, stok)
                        VALUES (:isbn, :judul, :kategori_id, :penulis_id, :penerbit_id, :tahun_terbit, :harga_beli, :harga_jual, :stok)';
                db()->prepare($sql)->execute($params);
                set_flash('success', 'Buku berhasil ditambahkan.');
            }

            redirect('modules/buku/index.php');
        }
    }

    $pageTitle = $isEdit ? 'Ubah Buku' : 'Tambah Buku';
    $activeMenu = 'buku';
    $formAction = $isEdit
        ? base_url('modules/buku/edit.php?id=' . $id)
        : base_url('modules/buku/create.php');

    require __DIR__ . '/../../includes/header.php';
    ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= e($pageTitle) ?></h1>
        <a href="<?= e(base_url('modules/buku/index.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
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

            <form method="post" action="<?= e($formAction) ?>">
                <?= csrf_field() ?>
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="judul" class="form-label">Judul Buku <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="judul" name="judul" maxlength="200" value="<?= e($data['judul']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="isbn" class="form-label">ISBN (Unik)</label>
                        <input type="text" class="form-control" id="isbn" name="isbn" maxlength="30" value="<?= e($data['isbn']) ?>" placeholder="Opsional, mis. 978-602-...">
                    </div>

                    <div class="col-md-4">
                        <label for="kategori_id" class="form-label">Kategori</label>
                        <select class="form-select" id="kategori_id" name="kategori_id">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($dropdowns['kategori'] as $opt): ?>
                                <option value="<?= (int) $opt['id'] ?>" <?= (string) $opt['id'] === $data['kategori_id'] ? 'selected' : '' ?>>
                                    <?= e($opt['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="penulis_id" class="form-label">Penulis</label>
                        <select class="form-select" id="penulis_id" name="penulis_id">
                            <option value="">-- Pilih Penulis --</option>
                            <?php foreach ($dropdowns['penulis'] as $opt): ?>
                                <option value="<?= (int) $opt['id'] ?>" <?= (string) $opt['id'] === $data['penulis_id'] ? 'selected' : '' ?>>
                                    <?= e($opt['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="penerbit_id" class="form-label">Penerbit</label>
                        <select class="form-select" id="penerbit_id" name="penerbit_id">
                            <option value="">-- Pilih Penerbit --</option>
                            <?php foreach ($dropdowns['penerbit'] as $opt): ?>
                                <option value="<?= (int) $opt['id'] ?>" <?= (string) $opt['id'] === $data['penerbit_id'] ? 'selected' : '' ?>>
                                    <?= e($opt['nama']) ?><?= !empty($opt['kota']) ? ' (' . e($opt['kota']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="tahun_terbit" class="form-label">Tahun Terbit</label>
                        <input type="number" class="form-control" id="tahun_terbit" name="tahun_terbit" min="1901" max="2155" value="<?= e($data['tahun_terbit']) ?>" placeholder="Mis. 2025">
                    </div>
                    <div class="col-md-3">
                        <label for="harga_beli" class="form-label">Harga Beli (Rp)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="harga_beli" name="harga_beli" value="<?= e($data['harga_beli']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="harga_jual" class="form-label">Harga Jual (Rp) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" class="form-control" id="harga_jual" name="harga_jual" value="<?= e($data['harga_jual']) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="stok" class="form-label">Stok <span class="text-danger">*</span></label>
                        <input type="number" min="0" step="1" class="form-control" id="stok" name="stok" value="<?= e($data['stok']) ?>" required>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Buku' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php
    require __DIR__ . '/../../includes/footer.php';
}
