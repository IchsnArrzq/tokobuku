<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helper.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/_service.php';

require_permission('penjualan.create');

$errors = [];
$selectedPelangganId = '';
$submittedItems = [];

if (is_post()) {
    require_csrf();

    $rawPelanggan = trim((string) ($_POST['pelanggan_id'] ?? ''));
    $selectedPelangganId = $rawPelanggan;
    $pelangganId = $rawPelanggan !== '' ? (int) $rawPelanggan : null;
    if ($pelangganId !== null && $pelangganId <= 0) {
        $errors[] = 'Pelanggan tidak valid.';
    }

    $postedItems = $_POST['items'] ?? [];
    if (is_array($postedItems)) {
        foreach ($postedItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            $bId = (int) ($item['buku_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($bId > 0 && $qty > 0) {
                $submittedItems[$bId] = ($submittedItems[$bId] ?? 0) + $qty;
            }
        }
    }

    if (empty($errors)) {
        try {
            $userId = (int) ($_SESSION['user']['id'] ?? 0);
            $penjualanId = process_penjualan_sale(db(), $userId, $pelangganId, is_array($postedItems) ? $postedItems : []);

            set_flash('success', 'Transaksi penjualan berhasil disimpan.');
            if (can('penjualan.read')) {
                redirect('modules/penjualan/detail.php?id=' . $penjualanId);
            }
            redirect('modules/penjualan/create.php');
        } catch (PDOException $e) {
            app_log('Gagal menyimpan transaksi penjualan', $e);
            $errors[] = 'Terjadi kesalahan pada database saat menyimpan transaksi penjualan.';
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            app_log('Kesalahan tak terduga pada transaksi penjualan', $e);
            $errors[] = 'Terjadi kesalahan saat menyimpan transaksi penjualan.';
        }
    }
}

$books = db()->query(
    'SELECT b.id, b.isbn, b.judul, b.harga_jual, b.stok, pn.nama AS penulis_nama, k.nama AS kategori_nama
     FROM buku b
     LEFT JOIN penulis pn ON pn.id = b.penulis_id
     LEFT JOIN kategori k ON k.id = b.kategori_id
     ORDER BY b.judul ASC'
)->fetchAll();

$customers = db()->query('SELECT id, nama, telepon FROM pelanggan ORDER BY nama ASC')->fetchAll();

$booksForJs = array_map(
    static fn (array $b): array => [
        'id' => (int) $b['id'],
        'isbn' => (string) ($b['isbn'] ?? ''),
        'judul' => (string) $b['judul'],
        'penulis' => (string) ($b['penulis_nama'] ?? ''),
        'kategori' => (string) ($b['kategori_nama'] ?? ''),
        'harga_jual' => (float) $b['harga_jual'],
        'stok' => (int) $b['stok'],
    ],
    $books
);

$initialCart = [];
foreach ($submittedItems as $bId => $qty) {
    $initialCart[] = ['buku_id' => $bId, 'qty' => $qty];
}

$pageTitle = 'Kasir Penjualan';
$activeMenu = 'penjualan';

require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Kasir Penjualan</h1>
        <p class="text-muted mb-0">Cari buku, atur keranjang belanja, dan simpan transaksi penjualan.</p>
    </div>
    <?php if (can('penjualan.read')): ?>
        <a href="<?= e(base_url('modules/penjualan/index.php')) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-clock-history me-1"></i> Riwayat Penjualan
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
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h5 mb-2">Katalog Buku</h2>
                <input type="search" id="bookSearchInput" class="form-control" placeholder="Cari judul buku, ISBN, atau penulis...">
            </div>
            <div class="card-body p-0 pos-catalog-scroll">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="ps-3">Buku</th>
                                <th class="text-end">Harga</th>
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

    <div class="col-lg-6">
        <form method="post" action="<?= e(base_url('modules/penjualan/create.php')) ?>" id="posForm" class="card shadow-sm border-0 h-100">
            <?= csrf_field() ?>
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">Keranjang Belanja</h2>
                <button type="button" id="clearCartBtn" class="btn btn-sm btn-outline-secondary d-none">Kosongkan</button>
            </div>
            <div class="card-body d-flex flex-column">
                <div class="mb-3">
                    <label for="pelanggan_id" class="form-label">Pelanggan (Opsional)</label>
                    <select class="form-select" id="pelanggan_id" name="pelanggan_id">
                        <option value="">-- Pelanggan Umum --</option>
                        <?php foreach ($customers as $cust): ?>
                            <option value="<?= (int) $cust['id'] ?>" <?= $selectedPelangganId === (string) $cust['id'] ? 'selected' : '' ?>>
                                <?= e($cust['nama']) ?><?= !empty($cust['telepon']) ? ' (' . e($cust['telepon']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="table-responsive flex-grow-1 mb-3 border rounded">
                    <table class="table table-sm align-middle mb-0 pos-cart-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-2">Judul</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center" style="width: 135px;">Qty</th>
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
                        <span class="text-muted fw-semibold">Total Belanja</span>
                        <span class="fs-4 fw-bold text-primary" id="grandTotalDisplay">Rp 0</span>
                    </div>
                </div>

                <button type="submit" id="submitSaleBtn" class="btn btn-primary btn-lg w-100" disabled>
                    <i class="bi bi-check2-circle me-1"></i> Simpan Transaksi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const books = <?= json_encode($booksForJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const initialCart = <?= json_encode($initialCart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    const bookMap = new Map();
    books.forEach(function (b) {
        bookMap.set(b.id, b);
    });

    const cart = new Map();
    initialCart.forEach(function (item) {
        const b = bookMap.get(item.buku_id);
        if (b && b.stok > 0) {
            cart.set(b.id, Math.max(1, Math.min(item.qty, b.stok)));
        }
    });

    const searchInput = document.getElementById('bookSearchInput');
    const catalogBody = document.getElementById('bookCatalogBody');
    const cartBody = document.getElementById('cartBody');
    const cartHiddenInputs = document.getElementById('cartHiddenInputs');
    const grandTotalDisplay = document.getElementById('grandTotalDisplay');
    const submitSaleBtn = document.getElementById('submitSaleBtn');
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
            td.colSpan = 4;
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
            if (b.penulis) metaParts.push(b.penulis);
            if (metaParts.length > 0) {
                const subEl = document.createElement('div');
                subEl.className = 'small text-muted';
                subEl.textContent = metaParts.join(' • ');
                tdInfo.appendChild(subEl);
            }

            const tdPrice = document.createElement('td');
            tdPrice.className = 'text-end text-nowrap';
            tdPrice.textContent = formatRupiah(b.harga_jual);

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
            btn.textContent = b.stok > 0 ? '+ Tambah' : 'Habis';
            btn.disabled = b.stok <= 0;
            btn.addEventListener('click', function () {
                addToCart(b.id);
            });
            tdAction.appendChild(btn);

            tr.appendChild(tdInfo);
            tr.appendChild(tdPrice);
            tr.appendChild(tdStock);
            tr.appendChild(tdAction);
            catalogBody.appendChild(tr);
        });
    }

    function addToCart(bukuId) {
        const book = bookMap.get(bukuId);
        if (!book || book.stok <= 0) return;

        const currentQty = cart.get(bukuId) || 0;
        if (currentQty >= book.stok) {
            window.alert('Jumlah melebihi stok tersedia (' + book.stok + ').');
            return;
        }
        cart.set(bukuId, currentQty + 1);
        renderCart();
    }

    function updateQty(bukuId, newQty) {
        const book = bookMap.get(bukuId);
        if (!book) return;

        const parsed = parseInt(newQty, 10);
        if (Number.isNaN(parsed) || parsed <= 0) {
            cart.delete(bukuId);
        } else if (parsed > book.stok) {
            cart.set(bukuId, book.stok);
        } else {
            cart.set(bukuId, parsed);
        }
        renderCart();
    }

    function renderCart() {
        cartBody.textContent = '';
        cartHiddenInputs.textContent = '';

        let grandTotal = 0;
        let idx = 0;

        if (cart.size === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 5;
            td.className = 'text-center text-muted py-4';
            td.textContent = 'Belum ada buku di keranjang.';
            tr.appendChild(td);
            cartBody.appendChild(tr);
            grandTotalDisplay.textContent = 'Rp 0';
            submitSaleBtn.disabled = true;
            clearCartBtn.classList.add('d-none');
            return;
        }

        cart.forEach(function (qty, bukuId) {
            const book = bookMap.get(bukuId);
            if (!book) return;

            const subtotal = book.harga_jual * qty;
            grandTotal += subtotal;

            const tr = document.createElement('tr');

            const tdTitle = document.createElement('td');
            tdTitle.className = 'ps-2';
            const nameDiv = document.createElement('div');
            nameDiv.className = 'fw-semibold small';
            nameDiv.textContent = book.judul;
            const stockDiv = document.createElement('div');
            stockDiv.className = 'text-muted';
            stockDiv.style.fontSize = '0.75rem';
            stockDiv.textContent = 'Stok: ' + book.stok;
            tdTitle.appendChild(nameDiv);
            tdTitle.appendChild(stockDiv);

            const tdPrice = document.createElement('td');
            tdPrice.className = 'text-end small text-nowrap';
            tdPrice.textContent = formatRupiah(book.harga_jual);

            const tdQty = document.createElement('td');
            const group = document.createElement('div');
            group.className = 'input-group input-group-sm';

            const btnMinus = document.createElement('button');
            btnMinus.type = 'button';
            btnMinus.className = 'btn btn-outline-secondary';
            btnMinus.textContent = '-';
            btnMinus.addEventListener('click', function () {
                updateQty(bukuId, qty - 1);
            });

            const inputQty = document.createElement('input');
            inputQty.type = 'number';
            inputQty.className = 'form-control text-center';
            inputQty.min = '1';
            inputQty.max = String(book.stok);
            inputQty.value = String(qty);
            inputQty.addEventListener('change', function () {
                updateQty(bukuId, inputQty.value);
            });

            const btnPlus = document.createElement('button');
            btnPlus.type = 'button';
            btnPlus.className = 'btn btn-outline-secondary';
            btnPlus.textContent = '+';
            btnPlus.disabled = qty >= book.stok;
            btnPlus.addEventListener('click', function () {
                updateQty(bukuId, qty + 1);
            });

            group.appendChild(btnMinus);
            group.appendChild(inputQty);
            group.appendChild(btnPlus);
            tdQty.appendChild(group);

            const tdSub = document.createElement('td');
            tdSub.className = 'text-end fw-semibold small text-nowrap';
            tdSub.textContent = formatRupiah(subtotal);

            const tdRemove = document.createElement('td');
            tdRemove.className = 'text-end pe-2';
            const btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'btn btn-sm btn-outline-danger';
            btnDel.title = 'Hapus item';
            btnDel.textContent = '×';
            btnDel.addEventListener('click', function () {
                cart.delete(bukuId);
                renderCart();
            });
            tdRemove.appendChild(btnDel);

            tr.appendChild(tdTitle);
            tr.appendChild(tdPrice);
            tr.appendChild(tdQty);
            tr.appendChild(tdSub);
            tr.appendChild(tdRemove);
            cartBody.appendChild(tr);

            const hidId = document.createElement('input');
            hidId.type = 'hidden';
            hidId.name = 'items[' + idx + '][buku_id]';
            hidId.value = String(bukuId);

            const hidQty = document.createElement('input');
            hidQty.type = 'hidden';
            hidQty.name = 'items[' + idx + '][qty]';
            hidQty.value = String(qty);

            cartHiddenInputs.appendChild(hidId);
            cartHiddenInputs.appendChild(hidQty);
            idx++;
        });

        grandTotalDisplay.textContent = formatRupiah(grandTotal);
        submitSaleBtn.disabled = false;
        clearCartBtn.classList.remove('d-none');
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
