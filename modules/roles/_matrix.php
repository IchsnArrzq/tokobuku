<?php
declare(strict_types=1);

function role_matrix_modules(): array
{
    return [
        'buku' => 'Buku',
        'kategori' => 'Kategori',
        'penulis' => 'Penulis',
        'penerbit' => 'Penerbit',
        'pelanggan' => 'Pelanggan',
        'penjualan' => 'Penjualan',
        'pembelian' => 'Pembelian',
        'laporan' => 'Laporan',
        'user' => 'Pengguna (user)',
        'role' => 'Role (role)',
    ];
}

function role_matrix_actions(): array
{
    return [
        'create' => 'Create',
        'read' => 'Read',
        'update' => 'Update',
        'delete' => 'Delete',
        'manage' => 'Manage',
    ];
}

function load_permission_matrix(): array
{
    $rows = db()->query('SELECT id, kode, deskripsi FROM permissions ORDER BY id ASC')->fetchAll();

    $matrix = [];
    $validIds = [];
    $roleManageId = null;

    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $kode = (string) $row['kode'];
        $validIds[] = $id;

        if ($kode === 'role.manage') {
            $roleManageId = $id;
        }

        $parts = explode('.', $kode, 2);
        if (count($parts) === 2) {
            [$modul, $aksi] = $parts;
            $matrix[$modul][$aksi] = [
                'id' => $id,
                'kode' => $kode,
                'deskripsi' => (string) ($row['deskripsi'] ?? ''),
            ];
        }
    }

    return [
        'all' => $rows,
        'valid_ids' => $validIds,
        'role_manage_id' => $roleManageId,
        'matrix' => $matrix,
    ];
}

function extract_selected_permission_ids(mixed $rawInput, array $matrixData, bool $isAdminRole): array
{
    $selectedIds = is_array($rawInput) ? array_unique(array_map('intval', $rawInput)) : [];
    $selectedIds = array_values(array_intersect($selectedIds, $matrixData['valid_ids']));

    if ($isAdminRole && $matrixData['role_manage_id'] !== null) {
        $roleManageId = (int) $matrixData['role_manage_id'];
        if (!in_array($roleManageId, $selectedIds, true)) {
            $selectedIds[] = $roleManageId;
        }
    }

    return $selectedIds;
}

function sync_role_permissions(PDO $pdo, int $roleId, array $selectedIds): void
{
    $delStmt = $pdo->prepare('DELETE FROM role_permissions WHERE role_id = :role_id');
    $delStmt->execute(['role_id' => $roleId]);

    if (!empty($selectedIds)) {
        $insStmt = $pdo->prepare(
            'INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)'
        );
        foreach ($selectedIds as $permId) {
            $insStmt->execute([
                'role_id' => $roleId,
                'permission_id' => $permId,
            ]);
        }
    }
}

function render_permission_matrix(array $matrixData, array $selectedIds, bool $isAdminRole = false): void
{
    $modules = role_matrix_modules();
    $actions = role_matrix_actions();
    $matrix = $matrixData['matrix'];
    ?>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-semibold">Matriks Hak Akses</span>
        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" data-matrix-toggle="all">Pilih Semua</button>
            <button type="button" class="btn btn-outline-secondary" data-matrix-toggle="none">Kosongkan</button>
        </div>
    </div>

    <div class="table-responsive border rounded">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Modul</th>
                    <?php foreach ($actions as $actionKey => $actionLabel): ?>
                        <th class="text-center" style="width: 120px;">
                            <?= e($actionLabel) ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($modules as $modulKey => $modulLabel): ?>
                    <tr>
                        <td class="fw-medium">
                            <?= e($modulLabel) ?>
                        </td>
                        <?php foreach ($actions as $actionKey => $actionLabel): ?>
                            <?php $perm = $matrix[$modulKey][$actionKey] ?? null; ?>
                            <td class="text-center">
                                <?php if ($perm !== null): ?>
                                    <?php
                                    $permId = (int) $perm['id'];
                                    $isRequiredAdminPerm = $isAdminRole && $perm['kode'] === 'role.manage';
                                    $isChecked = $isRequiredAdminPerm || in_array($permId, $selectedIds, true);
                                    ?>
                                    <div class="form-check d-inline-flex justify-content-center align-items-center m-0">
                                        <input
                                            class="form-check-input matrix-checkbox"
                                            type="checkbox"
                                            name="permissions[]"
                                            value="<?= $permId ?>"
                                            id="perm_<?= $permId ?>"
                                            title="<?= e($perm['kode']) ?>"
                                            <?= $isChecked ? 'checked' : '' ?>
                                            <?= $isRequiredAdminPerm ? 'disabled' : '' ?>
                                        >
                                        <?php if ($isRequiredAdminPerm): ?>
                                            <input type="hidden" name="permissions[]" value="<?= $permId ?>">
                                            <span class="badge text-bg-warning ms-1" title="Role Admin tidak boleh kehilangan izin role.manage">Wajib</span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
