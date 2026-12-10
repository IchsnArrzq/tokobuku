<?php
declare(strict_types=1);

function pelanggan_save_page(bool $isEdit): void
{
    require_permission($isEdit ? 'pelanggan.update' : 'pelanggan.create');

    $id = 0;
    $data = [
        'nama' => '',
        'telepon' => '',
        'alamat' => '',
    ];

    if ($isEdit) {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT id, nama, telepon, alamat FROM pelanggan WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            set_flash('danger', 'Pelanggan tidak ditemukan.');
            redirect('modules/pelanggan/index.php');
        }

        $data = [
            'nama' => (string) $row['nama'],
            'telepon' => (string) ($row['telepon'] ?? ''),
            'alamat' => (string) ($row['alamat'] ?? ''),
        ];
    }

    $errors = [];

    if (is_post()) {
        require_csrf();

        $data['nama'] = trim((string) ($_POST['nama'] ?? ''));
        $data['telepon'] = trim((string) ($_POST['telepon'] ?? ''));
        $data['alamat'] = trim((string) ($_POST['alamat'] ?? ''));

        if ($data['nama'] === '') {
            $errors[] = 'Nama pelanggan wajib diisi.';
        } elseif (mb_strlen($data['nama']) > 100) {
            $errors[] = 'Nama pelanggan maksimal 100 karakter.';
        }

        if ($data['telepon'] !== '' && mb_strlen($data['telepon']) > 20) {
            $errors[] = 'Nomor telepon maksimal 20 karakter.';
        }

        if ($data['alamat'] !== '' && mb_strlen($data['alamat']) > 1000) {
            $errors[] = 'Alamat maksimal 1000 karakter.';
        }

        if (empty($errors)) {
            $params = [
                'nama' => $data['nama'],
                'telepon' => $data['telepon'] !== '' ? $data['telepon'] : null,
                'alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
            ];

            if ($isEdit) {
                $params['id'] = $id;
                $sql = 'UPDATE pelanggan SET nama = :nama, telepon = :telepon, alamat = :alamat WHERE id = :id';
                db()->prepare($sql)->execute($params);
                set_flash('success', 'Data pelanggan berhasil diperbarui.');
            } else {
                $sql = 'INSERT INTO pelanggan (nama, telepon, alamat) VALUES (:nama, :telepon, :alamat)';
                db()->prepare($sql)->execute($params);
                set_flash('success', 'Pelanggan berhasil ditambahkan.');
            }

            redirect('modules/pelanggan/index.php');
        }
    }

    $pageTitle = $isEdit ? 'Ubah Pelanggan' : 'Tambah Pelanggan';
    $activeMenu = 'pelanggan';
    $formAction = $isEdit
        ? base_url('modules/pelanggan/edit.php?id=' . $id)
        : base_url('modules/pelanggan/create.php');

    require __DIR__ . '/../../includes/header.php';
    ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= e($pageTitle) ?></h1>
        <a href="<?= e(base_url('modules/pelanggan/index.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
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
                    <div class="col-md-7">
                        <label for="nama" class="form-label">Nama Pelanggan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama" name="nama" maxlength="100" value="<?= e($data['nama']) ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label for="telepon" class="form-label">Telepon</label>
                        <input type="text" class="form-control" id="telepon" name="telepon" maxlength="20" value="<?= e($data['telepon']) ?>" placeholder="Mis. 08123456789">
                    </div>
                    <div class="col-12">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="3" maxlength="1000"><?= e($data['alamat']) ?></textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pelanggan' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php
    require __DIR__ . '/../../includes/footer.php';
}
