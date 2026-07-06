<?php
$pageTitle = 'Transaksi Barang';
$pageHeader = 'Log Transaksi Persediaan';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
// Supervisor nggak boleh submit POST tapi boleh lihat halaman ini
$role = Auth::getRole();

// Cegah Supervisor catat transaksi (jaga-jaga kalau coba POST langsung)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role === 'supervisor') {
        Auth::setFlashError("Supervisor tidak diizinkan merekam transaksi.");
        header("Location: transaksi.php");
        exit;
    }

    $item_id = (int) ($_POST['item_id'] ?? 0);
    $type = trim($_POST['type'] ?? '');
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $transaction_date = trim($_POST['transaction_date'] ?? '');

    if ($item_id <= 0 || $quantity <= 0 || $type === '' || $transaction_date === '') {
        Auth::setFlashError("Semua form wajib diisi dengan benar.");
    } else {
        $db = Database::connect();
        try {
            $db->beginTransaction();

            // 1. Ambil data barang & kunci baris biar nggak bentrok (race condition)
            $stmtItem = $db->prepare("SELECT name, stock, unit FROM items WHERE id = ? FOR UPDATE");
            $stmtItem->execute([$item_id]);
            $item = $stmtItem->fetch();

            if (!$item) {
                throw new Exception("Barang tidak ditemukan.");
            }

            // 2. Cek stok cukup nggak buat transaksi keluar
            if (($type === 'out_usage' || $type === 'out_damaged') && $quantity > $item['stock']) {
                throw new Exception("Stok tidak mencukupi. Stok saat ini untuk '" . $item['name'] . "' hanya " . $item['stock'] . " " . $item['unit'] . ".");
            }

            // 3. Bikin kode transaksi unik
            // format: TRX-[IN/OUT]-YYYYMMDD-XXXX
            $typePrefix = ($type === 'in') ? 'IN' : 'OUT';
            $dateString = date('Ymd', strtotime($transaction_date));
            $randomSuffix = sprintf('%04d', rand(0, 9999));
            $transaction_code = "TRX-{$typePrefix}-{$dateString}-{$randomSuffix}";

            // 4. Simpan log transaksi
            $stmtTrx = $db->prepare("
                INSERT INTO transactions (transaction_code, item_id, type, quantity, description, user_id, transaction_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtTrx->execute([
                $transaction_code,
                $item_id,
                $type,
                $quantity,
                $description,
                Auth::getUserId(),
                $transaction_date
            ]);

            // 5. Update stok barang di gudang
            if ($type === 'in') {
                $stmtUpdate = $db->prepare("UPDATE items SET stock = stock + ? WHERE id = ?");
            } else {
                $stmtUpdate = $db->prepare("UPDATE items SET stock = stock - ? WHERE id = ?");
            }
            $stmtUpdate->execute([$quantity, $item_id]);

            $db->commit();
            Auth::setFlashSuccess("Transaksi {$transaction_code} berhasil dicatat.");
        } catch (Exception $e) {
            $db->rollBack();
            Auth::setFlashError($e->getMessage());
        }
    }
    header("Location: transaksi.php");
    exit;
}

// ----------------------------------------------------
// LOGIKA BACA DATA & FILTER
// ----------------------------------------------------
$db = Database::connect();
$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');

$query = "
    SELECT t.*, i.name as item_name, i.code as item_code, i.unit, u.name as user_name 
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN users u ON t.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $query .= " AND (t.transaction_code LIKE ? OR i.name LIKE ? OR i.code LIKE ?)";
    $searchWildcard = "%$search%";
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
}

if ($typeFilter !== '') {
    $query .= " AND t.type = ?";
    $params[] = $typeFilter;
}

if ($startDate !== '') {
    $query .= " AND t.transaction_date >= ?";
    $params[] = $startDate;
}

if ($endDate !== '') {
    $query .= " AND t.transaction_date <= ?";
    $params[] = $endDate;
}

$query .= " ORDER BY t.transaction_date DESC, t.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Ambil daftar barang buat dropdown di modal transaksi
$items = $db->query("SELECT id, code, name, stock, unit FROM items ORDER BY name ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Filter and Action Toolbar -->
<div class="mb-6 bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
    <form method="GET" action="transaksi.php" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
        <!-- Search -->
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Pencarian</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </span>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                    class="block w-full pl-9 pr-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition shadow-inner"
                    placeholder="Kode TRX, Nama/Kode Barang...">
            </div>
        </div>

        <!-- Type -->
        <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Jenis
                Transaksi</label>
            <select name="type"
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 transition shadow-inner">
                <option value="">Semua</option>
                <option value="in" <?= $typeFilter === 'in' ? 'selected' : '' ?>>Penerimaan (+)</option>
                <option value="out_usage" <?= $typeFilter === 'out_usage' ? 'selected' : '' ?>>Pemakaian (-)</option>
                <option value="out_damaged" <?= $typeFilter === 'out_damaged' ? 'selected' : '' ?>>Barang Rusak (-)
                </option>
            </select>
        </div>

        <!-- Date Range -->
        <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Mulai
                Tanggal</label>
            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>"
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 transition shadow-inner">
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Sampai
                Tanggal</label>
            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>"
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 transition shadow-inner">
        </div>

        <!-- Filter Actions -->
        <div
            class="md:col-span-5 flex flex-col sm:flex-row sm:justify-between items-center space-y-2 sm:space-y-0 pt-2 border-t border-gray-100">
            <div class="flex space-x-2">
                <button type="submit"
                    class="py-2 px-4 bg-slate-800 hover:bg-slate-950 text-white rounded-xl text-xs font-semibold shadow transition-all">
                    Terapkan Filter
                </button>
                <?php if ($search !== '' || $typeFilter !== '' || $startDate !== '' || $endDate !== ''): ?>
                    <a href="transaksi.php"
                        class="py-2 px-4 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs font-semibold transition">
                        Reset
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($role === 'admin' || $role === 'operator'): ?>
                <button type="button" onclick="openCreateModal()"
                    class="w-full sm:w-auto flex items-center justify-center space-x-2 py-2 px-4 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Catat Transaksi Baru</span>
                </button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Transactions Table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (empty($transactions)): ?>
        <div class="text-center py-12 text-gray-400">
            <svg class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                </path>
            </svg>
            <p class="text-lg font-semibold">Transaksi tidak ditemukan</p>
            <p class="text-sm">Silakan ubah kata kunci pencarian atau filter yang Anda terapkan.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">
                            Tanggal</th>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-44">
                            Kode TRX</th>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Barang
                        </th>
                        <th scope="col"
                            class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">
                            Jenis</th>
                        <th scope="col"
                            class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">
                            Jumlah</th>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            Keterangan</th>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-36">
                            Operator</th>
                        <th scope="col"
                            class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <?php foreach ($transactions as $trx): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?= date('d/m/Y', strtotime($trx['transaction_date'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-700">
                                <?= htmlspecialchars($trx['transaction_code']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($trx['item_name']) ?>
                                </div>
                                <div class="text-xs text-gray-400">Kode: <?= htmlspecialchars($trx['item_code']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <?php if ($trx['type'] === 'in'): ?>
                                    <span
                                        class="px-2.5 py-1 text-xs font-semibold bg-green-50 text-green-700 rounded-full border border-green-200">Penerimaan</span>
                                <?php elseif ($trx['type'] === 'out_usage'): ?>
                                    <span
                                        class="px-2.5 py-1 text-xs font-semibold bg-blue-50 text-blue-700 rounded-full border border-blue-200">Pemakaian</span>
                                <?php else: ?>
                                    <span
                                        class="px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-700 rounded-full border border-amber-200">Rusak</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-gray-800">
                                <?= number_format($trx['quantity']) ?> <span
                                    class="text-xs font-normal text-gray-500"><?= htmlspecialchars($trx['unit']) ?></span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate"
                                title="<?= htmlspecialchars($trx['description']) ?>">
                                <?= htmlspecialchars($trx['description'] ?: '-') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= htmlspecialchars($trx['user_name']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center space-x-1.5">
                                    <!-- Print PDF individual receipt -->
                                    <a href="transaksi-pdf.php?id=<?= $trx['id'] ?>" target="_blank"
                                        class="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition" title="Ekspor PDF">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                            </path>
                                        </svg>
                                    </a>

                                    <!-- Edit / Delete Restricted to Admin only -->
                                    <?php if ($role === 'admin'): ?>
                                        <a href="transaksi-edit.php?id=<?= $trx['id'] ?>"
                                            class="p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition"
                                            title="Ubah Transaksi">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z">
                                                </path>
                                            </svg>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- CREATE TRANSACTION MODAL -->
<?php if ($role === 'admin' || $role === 'operator'): ?>
    <div id="createTrxModal"
        class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
        <div
            class="bg-white rounded-2xl shadow-xl w-full max-w-md border border-gray-100 overflow-hidden transform transition-all">
            <div class="px-6 py-4 bg-slate-50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-gray-800 text-lg">Catat Transaksi Persediaan</h3>
                <button onclick="closeCreateModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>

            <form action="transaksi.php" method="POST" class="p-6 space-y-4">
                <!-- Barang / Item -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Barang Penolong</label>
                    <select id="trx_item_id" name="item_id" required onchange="updateItemStockInfo()"
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <option value="">-- Pilih Barang --</option>
                        <?php foreach ($items as $itm): ?>
                            <option value="<?= $itm['id'] ?>" data-stock="<?= $itm['stock'] ?>"
                                data-unit="<?= htmlspecialchars($itm['unit']) ?>">
                                <?= htmlspecialchars($itm['name']) ?> (Stok: <?= $itm['stock'] ?>
                                <?= htmlspecialchars($itm['unit']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <!-- Small Stock indicator -->
                    <p id="stock-indicator" class="text-xs text-gray-400 mt-1 hidden">Stok fisik saat ini: <span
                            id="indicator-val" class="font-bold text-gray-700"></span></p>
                </div>

                <!-- Type -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Transaksi</label>
                    <div class="grid grid-cols-3 gap-3">
                        <label
                            class="border border-gray-200 rounded-xl p-2 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-slate-50 transition peer-checked:border-green-500">
                            <input type="radio" name="type" value="in" required checked class="accent-primary-600 mb-1">
                            <span class="text-xs font-semibold text-green-700">Penerimaan</span>
                        </label>
                        <label
                            class="border border-gray-200 rounded-xl p-2 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-slate-50 transition">
                            <input type="radio" name="type" value="out_usage" class="accent-primary-600 mb-1">
                            <span class="text-xs font-semibold text-blue-700">Pemakaian</span>
                        </label>
                        <label
                            class="border border-gray-200 rounded-xl p-2 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-slate-50 transition">
                            <input type="radio" name="type" value="out_damaged" class="accent-primary-600 mb-1">
                            <span class="text-xs font-semibold text-amber-700">Barang Rusak</span>
                        </label>
                    </div>
                </div>

                <!-- Quantity -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah (Quantity)</label>
                    <div class="relative rounded-xl">
                        <input type="number" name="quantity" min="1" required placeholder="0"
                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <span id="trx_unit_label" class="text-gray-400 text-sm">-</span>
                        </div>
                    </div>
                </div>

                <!-- Transaction Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Transaksi</label>
                    <input type="date" name="transaction_date" value="<?= date('Y-m-d') ?>" required
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan / Memo</label>
                    <textarea name="description" rows="2" placeholder="Tulis catatan penyerahan / penerimaan..."
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                </div>

                <div class="pt-4 flex justify-end space-x-3 border-t border-gray-100">
                    <button type="button" onclick="closeCreateModal()"
                        class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold transition">
                        Catat Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Javascript handlers -->
<script>
    function openCreateModal() {
        document.getElementById('createTrxModal').classList.remove('hidden');
    }
    function closeCreateModal() {
        document.getElementById('createTrxModal').classList.add('hidden');
    }

    function updateItemStockInfo() {
        const select = document.getElementById('trx_item_id');
        const selectedOption = select.options[select.selectedIndex];
        const indicator = document.getElementById('stock-indicator');
        const indicatorVal = document.getElementById('indicator-val');
        const unitLabel = document.getElementById('trx_unit_label');

        if (selectedOption && selectedOption.value !== '') {
            const stock = selectedOption.getAttribute('data-stock');
            const unit = selectedOption.getAttribute('data-unit');
            indicatorVal.innerText = stock + ' ' + unit;
            unitLabel.innerText = unit;
            indicator.classList.remove('hidden');
        } else {
            indicator.classList.add('hidden');
            unitLabel.innerText = '-';
        }
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>