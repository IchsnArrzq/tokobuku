<?php

declare(strict_types=1);

function master_crud_index(array $cfg): void
{
    $permPrefix = $cfg['permission'];
    require_permission($permPrefix . '.read');

    $q = trim((string) ($_GET['q'] ?? ''));
    $requestedPage = max(1, (int) ($_GET['page'] ?? 1));
    $table = $cfg['table'];
    $fkCol = $cfg['fk_column'];
    $fields = $cfg['fields'];

    $whereSql = '';
    $params = [];
    if ($q !== '') {
        $likes = [];
        foreach ($cfg['search_columns'] as $idx => $col) {
            $paramName = 'q_' . $idx;
            $likes[] = "t.$col LIKE :$paramName ESCAPE '\\\\'";
            $params[$paramName] = '%' . like_escape($q) . '%';
        }
        $whereSql = 'WHERE (' . implode(' OR ', $likes) . ')';
    }

    $countStmt = db()->prepare("SELECT COUNT(*) FROM $table t $whereSql");
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();

    $pagination = paginate_params($totalRows, 10, $requestedPage);

    $selectCols = ['t.id'];
    foreach (array_keys($fields) as $col) {
        $selectCols[] = "t.$col";
    }
    $selectList = implode(', ', $selectCols);

    $sql = "SELECT $selectList, COUNT(b.id) AS jumlah_buku
            FROM $table t
            LEFT JOIN buku b ON b.$fkCol = t.id
            $whereSql
            GROUP BY $selectList
            ORDER BY t.nama ASC, t.id ASC
            LIMIT :limit OFFSET :offset";

    $stmt = db()->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $pageTitle = $cfg['title'];
    $activeMenu = $cfg['menu'];

    require __DIR__ . '/header.php';
?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1"><?= e($cfg['title']) ?></h1>
            <p class="text-muted mb-0"><?= e($cfg['subtitle']) ?></p>
        </div>
        <?php if (can($permPrefix . '.create')): ?>
            <a href="<?= e(base_url('modules/' . $cfg['slug'] . '/create.php')) ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Tambah <?= e($cfg['singular']) ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="get" action="<?= e(base_url('modules/' . $cfg['slug'] . '/index.php')) ?>" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= e($cfg['search_placeholder']) ?>">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="bi bi-search me-1"></i> Cari
                        </button>
                    </div>
                </div>
                <?php if ($q !== ''): ?>
                    <div class="col-auto">
                        <a href="<?= e(base_url('modules/' . $cfg['slug'] . '/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <?php foreach ($fields as $field): ?>
                                <th><?= e($field['label']) ?></th>
                            <?php endforeach; ?>
                            <th class="text-center" style="width: 130px;">Jumlah Buku</th>
                            <?php if (can_any([$permPrefix . '.update', $permPrefix . '.delete'])): ?>
                                <th class="text-end" style="width: 180px;">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="<?= count($fields) + (can_any([$permPrefix . '.update', $permPrefix . '.delete']) ? 3 : 2) ?>" class="text-center text-muted py-4">
                                    <?php if ($q !== ''): ?>
                                        Data tidak ditemukan untuk pencarian "<?= e($q) ?>".
                                    <?php else: ?>
                                        Belum ada <?= e(strtolower($cfg['singular'])) ?>.<?php if (can($permPrefix . '.create')): ?> <a href="<?= e(base_url('modules/' . $cfg['slug'] . '/create.php')) ?>" class="fw-semibold text-decoration-none">Tambah <?= e(strtolower($cfg['singular'])) ?> pertama.</a><?php endif; ?>
                                <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $index => $row): ?>
                                <tr>
                                    <td><?= $pagination['offset'] + $index + 1 ?></td>
                                    <?php foreach ($fields as $col => $field): ?>
                                        <td class="<?= $col === 'nama' ? 'fw-semibold' : '' ?>">
                                            <?= e(($row[$col] ?? '') !== '' ? $row[$col] : '-') ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="text-center">
                                        <span class="badge text-bg-secondary"><?= (int) $row['jumlah_buku'] ?></span>
                                    </td>
                                    <?php if (can_any([$permPrefix . '.update', $permPrefix . '.delete'])): ?>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1">
                                                <?php if (can($permPrefix . '.update')): ?>
                                                    <a href="<?= e(base_url('modules/' . $cfg['slug'] . '/edit.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-outline-warning">
                                                        <i class="bi bi-pencil-square me-1"></i> Ubah
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (can($permPrefix . '.delete')): ?>
                                                    <form method="post" action="<?= e(base_url('modules/' . $cfg['slug'] . '/delete.php')) ?>" class="d-inline" data-confirm="Yakin ingin menghapus <?= e(strtolower($cfg['singular'])) ?> <?= e($row['nama']) ?>?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="bi bi-trash me-1"></i> Hapus
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php render_pagination($pagination, 'modules/' . $cfg['slug'] . '/index.php', ['q' => $q]); ?>
        </div>
    </div>
<?php
    require __DIR__ . '/footer.php';
}

function master_crud_save(array $cfg, bool $isEdit): void
{
    $permPrefix = $cfg['permission'];
    require_permission($permPrefix . ($isEdit ? '.update' : '.create'));

    $table = $cfg['table'];
    $fields = $cfg['fields'];
    $id = 0;
    $values = [];

    if ($isEdit) {
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $colList = implode(', ', array_keys($fields));
        $stmt = db()->prepare("SELECT id, $colList FROM $table WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $existing = $stmt->fetch();

        if (!$existing) {
            set_flash('danger', $cfg['singular'] . ' tidak ditemukan.');
            redirect('modules/' . $cfg['slug'] . '/index.php');
        }

        foreach ($fields as $col => $meta) {
            $values[$col] = (string) ($existing[$col] ?? '');
        }
    } else {
        foreach ($fields as $col => $meta) {
            $values[$col] = '';
        }
    }

    $errors = [];

    if (is_post()) {
        require_csrf();

        foreach ($fields as $col => $meta) {
            $val = trim((string) ($_POST[$col] ?? ''));
            $values[$col] = $val;
            $label = $meta['label'];
            $maxLen = (int) ($meta['max'] ?? 100);

            if (!empty($meta['required']) && $val === '') {
                $errors[] = $label . ' wajib diisi.';
            } elseif ($val !== '' && mb_strlen($val) > $maxLen) {
                $errors[] = $label . ' maksimal ' . $maxLen . ' karakter.';
            }

            if (!empty($meta['unique']) && $val !== '') {
                if ($isEdit) {
                    $uStmt = db()->prepare("SELECT COUNT(*) FROM $table WHERE $col = :val AND id <> :id");
                    $uStmt->execute(['val' => $val, 'id' => $id]);
                } else {
                    $uStmt = db()->prepare("SELECT COUNT(*) FROM $table WHERE $col = :val");
                    $uStmt->execute(['val' => $val]);
                }
                if ((int) $uStmt->fetchColumn() > 0) {
                    $errors[] = $label . ' sudah terdaftar.';
                }
            }
        }

        if (empty($errors)) {
            $params = [];
            foreach ($fields as $col => $meta) {
                $params[$col] = ($values[$col] === '' && empty($meta['required'])) ? null : $values[$col];
            }

            if ($isEdit) {
                $setParts = [];
                foreach (array_keys($fields) as $col) {
                    $setParts[] = "$col = :$col";
                }
                $params['id'] = $id;
                $sql = "UPDATE $table SET " . implode(', ', $setParts) . " WHERE id = :id";
                db()->prepare($sql)->execute($params);
                set_flash('success', $cfg['singular'] . ' berhasil diperbarui.');
            } else {
                $cols = implode(', ', array_keys($fields));
                $placeholders = implode(', ', array_map(static fn(string $c): string => ':' . $c, array_keys($fields)));
                $sql = "INSERT INTO $table ($cols) VALUES ($placeholders)";
                db()->prepare($sql)->execute($params);
                set_flash('success', $cfg['singular'] . ' berhasil ditambahkan.');
            }

            redirect('modules/' . $cfg['slug'] . '/index.php');
        }
    }

    $actionTitle = ($isEdit ? 'Ubah ' : 'Tambah ') . $cfg['singular'];
    $pageTitle = $actionTitle;
    $activeMenu = $cfg['menu'];
    $formAction = $isEdit
        ? base_url('modules/' . $cfg['slug'] . '/edit.php?id=' . $id)
        : base_url('modules/' . $cfg['slug'] . '/create.php');

    require __DIR__ . '/header.php';
?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= e($actionTitle) ?></h1>
        <a href="<?= e(base_url('modules/' . $cfg['slug'] . '/index.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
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

                <?php foreach ($fields as $col => $meta): ?>
                    <div class="mb-3">
                        <label for="<?= e($col) ?>" class="form-label">
                            <?= e($meta['label']) ?>
                            <?php if (!empty($meta['required'])): ?>
                                <span class="text-danger">*</span>
                            <?php endif; ?>
                        </label>
                        <input
                            type="text"
                            class="form-control"
                            id="<?= e($col) ?>"
                            name="<?= e($col) ?>"
                            maxlength="<?= (int) ($meta['max'] ?? 100) ?>"
                            value="<?= e($values[$col]) ?>"
                            <?= !empty($meta['required']) ? 'required' : '' ?>>
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan ' . e($cfg['singular']) ?>
                </button>
            </form>
        </div>
    </div>
<?php
    require __DIR__ . '/footer.php';
}

function master_crud_delete(array $cfg): void
{
    $permPrefix = $cfg['permission'];
    require_permission($permPrefix . '.delete');
    require_csrf();

    $id = (int) ($_POST['id'] ?? 0);
    $table = $cfg['table'];
    $fkCol = $cfg['fk_column'];

    $stmt = db()->prepare("SELECT id, nama FROM $table WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    if (!$row) {
        set_flash('warning', $cfg['singular'] . ' tidak ditemukan.');
        redirect('modules/' . $cfg['slug'] . '/index.php');
    }

    $usedStmt = db()->prepare("SELECT COUNT(*) FROM buku WHERE $fkCol = :id");
    $usedStmt->execute(['id' => $id]);
    $usedCount = (int) $usedStmt->fetchColumn();

    if ($usedCount > 0) {
        set_flash(
            'danger',
            $cfg['singular'] . ' "' . $row['nama'] . '" tidak dapat dihapus karena masih dipakai oleh ' . $usedCount . ' data buku.'
        );
        redirect('modules/' . $cfg['slug'] . '/index.php');
    }

    try {
        $delStmt = db()->prepare("DELETE FROM $table WHERE id = :id");
        $delStmt->execute(['id' => $id]);
        set_flash('success', $cfg['singular'] . ' "' . $row['nama'] . '" berhasil dihapus.');
    } catch (PDOException $e) {
        app_log('Gagal menghapus data master ' . $table . ' ID ' . $id, $e);
        set_flash(
            'danger',
            $cfg['singular'] . ' "' . $row['nama'] . '" tidak dapat dihapus karena masih terkait dengan data buku.'
        );
    }

    redirect('modules/' . $cfg['slug'] . '/index.php');
}
