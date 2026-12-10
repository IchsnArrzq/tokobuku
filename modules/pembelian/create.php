<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_service.php';

require_permission('pembelian.create');

$errors = [];
$supplier = '';
$submittedItems = [];

if (is_post()) {
    require_csrf();

    $supplier = trim((string) ($_POST['supplier'] ?? ''));
    $postedItems = $_POST['items'] ?? [];

    if (is_array($postedItems)) {
        foreach ($postedItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            $bId = (int) ($item['buku_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            $harga = (float) ($item['harga'] ?? 0);
            if ($bId > 0) {
                $submittedItems[$bId] = [
                    'buku_id' => $bId,
                    'qty' => max(1, $qty),
                    'harga' => max(0, $harga),
                ];
            }
        }
    }

    try {
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $pembelianId = process_pembelian(
            db(),
            $userId,
            $supplier,
            is_array($postedItems) ? $postedItems : []
        );

        set_flash('success', 'Pembelian / stok masuk berhasil dicatat.');
        if (can('pembelian.read')) {
            redirect('modules/pembelian/detail.php?id=' . $pembelianId);
        }
        redirect('modules/pembelian/create.php');
    } catch (PDOException $e) {
        app_log('Gagal menyimpan transaksi pembelian', $e);
        $errors[] = 'Terjadi kesalahan pada database saat menyimpan transaksi pembelian.';
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    } catch (Throwable $e) {
        app_log('Kesalahan tak terduga pada transaksi pembelian', $e);
        $errors[] = 'Terjadi kesalahan saat menyimpan transaksi pembelian.';
    }
}

$books = db()->query(
    'SELECT b.id, b.isbn, b.judul, b.harga_beli, b.stok, pn.nama AS penulis_nama, pb.nama AS penerbit_nama
     FROM buku b
     LEFT JOIN penulis pn ON pn.id = b.penulis_id
     LEFT JOIN penerbit pb ON pb.id = b.penerbit_id
     ORDER BY b.judul ASC'
)->fetchAll();

$booksForJs = array_map(
    static fn (array $b): array => [
        'id' => (int) $b['id'],
        'isbn' => (string) ($b['isbn'] ?? ''),
        'judul' => (string) $b['judul'],
        'penulis' => (string) ($b['penulis_nama'] ?? ''),
        'penerbit' => (string) ($b['penerbit_nama'] ?? ''),
        'harga_beli' => (float) $b['harga_beli'],
        'stok' => (int) $b['stok'],
    ],
    $books
);

$initialItems = array_values($submittedItems);

$pageTitle = 'Catat Pembelian / Stok Masuk';
$activeMenu = 'pembelian';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Catat Pembelian / Stok Masuk</h1>
        <p class="text-muted mb-0">Pilih buku dari katalog, masukkan jumlah dan harga beli, serta nama supplier.</p>
    </div>
    <?php if (can('pembelian.read')): ?>
        <a href="<?= e(base_url('modules/pembelian/index.php')) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-clock-history me-1"></i> Riwayat Pembelian
        </a>
    <?php endif; ?>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h5 mb-2">Pilih Buku</h2>
                <input type="search" id="bookSearchInput" class="form-control" placeholder="Cari judul, ISBN, atau penulis...">
            </div>
            <div class="card-body p-0 pos-catalog-scroll">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="ps-3">Buku</th>
                                <th class="text-center">Stok</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bookCatalogBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <form method="post" action="<?= e(base_url('modules/pembelian/create.php')) ?>" id="purchaseForm" class="card shadow-sm border-0 h-100">
            <?= csrf_field() ?>
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Daftar Pembelian</h2>
                <button type="button" id="clearCartBtn" class="btn btn-sm btn-outline-secondary d-none">Kosongkan</button>
            </div>
            <div class="card-body d-flex flex-column">
                <div class="mb-3">
                    <label for="supplier" class="form-label">Nama Supplier <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="supplier" name="supplier" maxlength="100" value="<?= e($supplier) ?>" placeholder="Mis. Distributor Gramedia / CV Pustaka Jaya" required>
                </div>

                <div class="table-responsive flex-grow-1 mb-3 border rounded">
                    <table class="table table-sm align-middle mb-0 pos-cart-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-2">Judul Buku</th>
                                <th style="width: 100px;">Qty</th>
                                <th style="width: 150px;">Harga Beli (Rp)</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-end pe-2" style="width: 44px;"></th>
                            </tr>
                        </thead>
                        <tbody id="cartBody"></tbody>
                    </table>
                </div>

                <div id="cartHiddenInputs"></div>

                <div class="bg-light border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted fw-semibold">Total Pembelian</span>
                        <span class="fs-4 fw-bold text-primary" id="grandTotalDisplay">Rp 0</span>
                    </div>
                </div>

                <button type="submit" id="submitBtn" class="btn btn-primary btn-lg w-100" disabled>
                    <i class="bi bi-box-arrow-in-down me-1"></i> Simpan Pembelian &amp; Tambah Stok
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const books = <?= json_encode($booksForJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const initialItems = <?= json_encode($initialItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    const bookMap = new Map();
    books.forEach(function (b) {
        bookMap.set(b.id, b);
    });

    const cart = new Map();
    initialItems.forEach(function (item) {
        if (bookMap.has(item.buku_id)) {
            cart.set(item.buku_id, {
                qty: Math.max(1, parseInt(item.qty, 10) || 1),
                harga: Math.max(0, parseFloat(item.harga) || 0)
            });
        }
    });

    const searchInput = document.getElementById('bookSearchInput');
    const catalogBody = document.getElementById('bookCatalogBody');
    const cartBody = document.getElementById('cartBody');
    const cartHiddenInputs = document.getElementById('cartHiddenInputs');
    const grandTotalDisplay = document.getElementById('grandTotalDisplay');
    const submitBtn = document.getElementById('submitBtn');
    const clearCartBtn = document.getElementById('clearCartBtn');

    function formatRupiah(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function renderCatalog() {
        const query = searchInput.value.trim().toLowerCase();
        const filtered = books.filter(function (b) {
            if (!query) return true;
            return b.judul.toLowerCase().includes(query)
                || b.isbn.toLowerCase().includes(query)
                || b.penulis.toLowerCase().includes(query);
        });

        catalogBody.textContent = '';

        if (filtered.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 3;
            td.className = 'text-center text-muted py-4';
            td.textContent = 'Buku tidak ditemukan.';
            tr.appendChild(td);
            catalogBody.appendChild(tr);
            return;
        }

        filtered.forEach(function (b) {
            const tr = document.createElement('tr');

            const tdInfo = document.createElement('td');
            tdInfo.className = 'ps-3';
            const titleEl = document.createElement('div');
            titleEl.className = 'fw-semibold';
            titleEl.textContent = b.judul;
            tdInfo.appendChild(titleEl);

            const metaParts = [];
            if (b.isbn) metaParts.push('ISBN: ' + b.isbn);
            if (b.harga_beli > 0) metaParts.push('Harga beli terakhir: ' + formatRupiah(b.harga_beli));
            if (metaParts.length > 0) {
                const subEl = document.createElement('div');
                subEl.className = 'small text-muted';
                subEl.textContent = metaParts.join(' • ');
                tdInfo.appendChild(subEl);
            }

            const tdStock = document.createElement('td');
            tdStock.className = 'text-center';
            const badge = document.createElement('span');
            badge.className = b.stok === 0
                ? 'badge text-bg-danger'
                : (b.stok <= 5 ? 'badge text-bg-warning' : 'badge text-bg-success');
            badge.textContent = String(b.stok);
            tdStock.appendChild(badge);

            const tdAction = document.createElement('td');
            tdAction.className = 'text-end pe-3';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-outline-primary';
            btn.textContent = '+ Pilih';
            btn.addEventListener('click', function () {
                addToCart(b.id);
            });
            tdAction.appendChild(btn);

            tr.appendChild(tdInfo);
            tr.appendChild(tdStock);
            tr.appendChild(tdAction);
            catalogBody.appendChild(tr);
        });
    }

    function addToCart(bukuId) {
        const book = bookMap.get(bukuId);
        if (!book) return;

        if (cart.has(bukuId)) {
            const entry = cart.get(bukuId);
            entry.qty += 1;
        } else {
            cart.set(bukuId, {
                qty: 1,
                harga: book.harga_beli > 0 ? book.harga_beli : 0
            });
        }
        renderCart();
    }

    function syncTotalsOnly() {
        let grandTotal = 0;
        cartHiddenInputs.textContent = '';
        let idx = 0;

        cart.forEach(function (entry, bukuId) {
            const subtotal = entry.qty * entry.harga;
            grandTotal += subtotal;

            const subCell = document.getElementById('subtotal_' + bukuId);
            if (subCell) {
                subCell.textContent = formatRupiah(subtotal);
            }

            const hidId = document.createElement('input');
            hidId.type = 'hidden';
            hidId.name = 'items[' + idx + '][buku_id]';
            hidId.value = String(bukuId);

            const hidQty = document.createElement('input');
            hidQty.type = 'hidden';
            hidQty.name = 'items[' + idx + '][qty]';
            hidQty.value = String(entry.qty);

            const hidHarga = document.createElement('input');
            hidHarga.type = 'hidden';
            hidHarga.name = 'items[' + idx + '][harga]';
            hidHarga.value = String(entry.harga);

            cartHiddenInputs.appendChild(hidId);
            cartHiddenInputs.appendChild(hidQty);
            cartHiddenInputs.appendChild(hidHarga);
            idx++;
        });

        grandTotalDisplay.textContent = formatRupiah(grandTotal);
    }

    function renderCart() {
        cartBody.textContent = '';

        if (cart.size === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 5;
            td.className = 'text-center text-muted py-4';
            td.textContent = 'Belum ada buku yang dipilih.';
            tr.appendChild(td);
            cartBody.appendChild(tr);
            cartHiddenInputs.textContent = '';
            grandTotalDisplay.textContent = 'Rp 0';
            submitBtn.disabled = true;
            clearCartBtn.classList.add('d-none');
            return;
        }

        cart.forEach(function (entry, bukuId) {
            const book = bookMap.get(bukuId);
            if (!book) return;

            const tr = document.createElement('tr');

            const tdTitle = document.createElement('td');
            tdTitle.className = 'ps-2';
            const nameDiv = document.createElement('div');
            nameDiv.className = 'fw-semibold small';
            nameDiv.textContent = book.judul;
            const stockDiv = document.createElement('div');
            stockDiv.className = 'text-muted';
            stockDiv.style.fontSize = '0.75rem';
            stockDiv.textContent = 'Stok saat ini: ' + book.stok;
            tdTitle.appendChild(nameDiv);
            tdTitle.appendChild(stockDiv);

            const tdQty = document.createElement('td');
            const inputQty = document.createElement('input');
            inputQty.type = 'number';
            inputQty.className = 'form-control form-control-sm text-center';
            inputQty.min = '1';
            inputQty.step = '1';
            inputQty.required = true;
            inputQty.value = String(entry.qty);
            inputQty.addEventListener('input', function () {
                const parsed = parseInt(inputQty.value, 10);
                entry.qty = (!Number.isNaN(parsed) && parsed > 0) ? parsed : 1;
                syncTotalsOnly();
            });
            tdQty.appendChild(inputQty);

            const tdHarga = document.createElement('td');
            const inputHarga = document.createElement('input');
            inputHarga.type = 'number';
            inputHarga.className = 'form-control form-control-sm text-end';
            inputHarga.min = '1';
            inputHarga.step = '0.01';
            inputHarga.required = true;
            inputHarga.value = entry.harga > 0 ? String(entry.harga) : '';
            inputHarga.placeholder = '0';
            inputHarga.addEventListener('input', function () {
                const parsed = parseFloat(inputHarga.value);
                entry.harga = (!Number.isNaN(parsed) && parsed > 0) ? parsed : 0;
                syncTotalsOnly();
            });
            tdHarga.appendChild(inputHarga);

            const tdSub = document.createElement('td');
            tdSub.className = 'text-end fw-semibold small text-nowrap';
            tdSub.id = 'subtotal_' + bukuId;

            const tdRemove = document.createElement('td');
            tdRemove.className = 'text-end pe-2';
            const btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'btn btn-sm btn-outline-danger';
            btnDel.title = 'Hapus baris';
            btnDel.textContent = '×';
            btnDel.addEventListener('click', function () {
                cart.delete(bukuId);
                renderCart();
            });
            tdRemove.appendChild(btnDel);

            tr.appendChild(tdTitle);
            tr.appendChild(tdQty);
            tr.appendChild(tdHarga);
            tr.appendChild(tdSub);
            tr.appendChild(tdRemove);
            cartBody.appendChild(tr);
        });

        submitBtn.disabled = false;
        clearCartBtn.classList.remove('d-none');
        syncTotalsOnly();
    }

    searchInput.addEventListener('input', renderCatalog);
    clearCartBtn.addEventListener('click', function () {
        cart.clear();
        renderCart();
    });

    renderCatalog();
    renderCart();
});
</script>
<?php
require __DIR__ . '/../../includes/footer.php';
