<?php
$pageTitle = 'Laporan Transaksi';
$pageHeader = 'Laporan Transaksi Persediaan';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
$db = Database::connect();

// Ambil filter input
$startDate = trim($_GET['start_date'] ?? date('Y-m-01')); // Default tgl 1 bulan ini
$endDate = trim($_GET['end_date'] ?? date('Y-m-d'));      // Default hari ini
$typeFilter = trim($_GET['type'] ?? '');
$itemId = (int) ($_GET['item_id'] ?? 0);

// Buat query untuk summary dan lists
$query = "
    SELECT t.*, i.name as item_name, i.code as item_code, i.unit, u.name as user_name 
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN users u ON t.user_id = u.id
    WHERE t.transaction_date BETWEEN ? AND ?
";
$params = [$startDate, $endDate];

if ($typeFilter !== '') {
    $query .= " AND t.type = ?";
    $params[] = $typeFilter;
}

if ($itemId > 0) {
    $query .= " AND t.item_id = ?";
    $params[] = $itemId;
}

$query .= " ORDER BY t.transaction_date ASC, t.created_at ASC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$reportData = $stmt->fetchAll();

// Hitung aggregate statistics
$totalIn = 0;
$totalOut = 0;
$totalTransactionsCount = count($reportData);

foreach ($reportData as $row) {
    if ($row['type'] === 'in') {
        $totalIn += $row['quantity'];
    } else {
        $totalOut += $row['quantity'];
    }
}

// Ambil list items untuk selection
$itemsList = $db->query("SELECT id, name, code FROM items ORDER BY name ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Filter Card -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
    <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-4">Parameter Laporan</h3>
    <form method="GET" action="laporan.php" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Mulai Tanggal</label>
            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" required
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition shadow-inner">
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Sampai Tanggal</label>
            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" required
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition shadow-inner">
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Jenis Transaksi</label>
            <select name="type"
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 transition shadow-inner">
                <option value="">Semua Transaksi</option>
                <option value="in" <?= $typeFilter === 'in' ? 'selected' : '' ?>>Penerimaan (Barang Masuk)</option>
                <option value="out_usage" <?= $typeFilter === 'out_usage' ? 'selected' : '' ?>>Pemakaian (Barang Keluar)
                </option>
                <option value="out_damaged" <?= $typeFilter === 'out_damaged' ? 'selected' : '' ?>>Barang Rusak / Afval
                </option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1.5">Pilih Barang</label>
            <select name="item_id"
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 transition shadow-inner">
                <option value="0">Semua Barang</option>
                <?php foreach ($itemsList as $itm): ?>
                    <option value="<?= $itm['id'] ?>" <?= $itemId === (int) $itm['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($itm['name']) ?> (<?= htmlspecialchars($itm['code']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Submit dan PDF Actions -->
        <div
            class="md:col-span-4 flex flex-col sm:flex-row items-center sm:justify-between space-y-2 sm:space-y-0 pt-4 border-t border-gray-50 mt-2">
            <div class="flex space-x-2 w-full sm:w-auto">
                <button type="submit"
                    class="w-full sm:w-auto py-2 px-5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold transition shadow">
                    Tampilkan Laporan
                </button>
                <a href="laporan.php"
                    class="py-2 px-4 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs font-semibold text-center transition">
                    Reset
                </a>
            </div>

            <?php if ($totalTransactionsCount > 0): ?>
                <a href="laporan-pdf.php?<?= http_build_query($_GET) ?>" target="_blank"
                    class="w-full sm:w-auto flex items-center justify-center space-x-2 py-2 px-5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition-all">
                    <!-- PDF Icon -->
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                        </path>
                    </svg>
                    <span>Unduh Laporan (PDF)</span>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Laporan Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase">Jumlah Baris Log</p>
        <p class="text-xl font-bold text-gray-800 mt-1"><?= number_format($totalTransactionsCount) ?> Transaksi</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase text-green-600">Total Barang Masuk</p>
        <p class="text-xl font-bold text-green-600 mt-1">+ <?= number_format($totalIn) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase text-blue-600">Total Barang Keluar</p>
        <p class="text-xl font-bold text-blue-600 mt-1">- <?= number_format($totalOut) ?></p>
    </div>
</div>

<!-- Tabel Laporan -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 bg-slate-50 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-gray-800">Tabel Rincian Laporan</h3>
        <span class="text-xs text-gray-400">Periode: <?= date('d/m/Y', strtotime($startDate)) ?> s/d
            <?= date('d/m/Y', strtotime($endDate)) ?></span>
    </div>

    <?php if (empty($reportData)): ?>
        <div class="text-center py-12 text-gray-400">
            <p>Tidak ada transaksi yang cocok untuk parameter yang ditentukan.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col"
                            class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">
                            Tanggal</th>
                        <th scope="col"
                            class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-40">
                            Kode TRX</th>
                        <th scope="col"
                            class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">
                            Kode Barang</th>
                        <th scope="col"
                            class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama
                            Bahan Penunjang</th>
                        <th scope="col"
                            class="px-6 py-3.5 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">
                            Tipe</th>
                        <th scope="col"
                            class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">
                            Jumlah</th>
                        <th scope="col"
                            class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            Memo/Keterangan</th>
                        <th scope="col"
                            class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">
                            Operator</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <?php foreach ($reportData as $row): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?= date('d/m/Y', strtotime($row['transaction_date'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-700">
                                <?= htmlspecialchars($row['transaction_code']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 font-mono">
                                <?= htmlspecialchars($row['item_code']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-800">
                                <?= htmlspecialchars($row['item_name']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <?php if ($row['type'] === 'in'): ?>
                                    <span
                                        class="px-2 py-0.5 text-xs font-semibold bg-green-50 text-green-700 rounded-full border border-green-200">Masuk</span>
                                <?php elseif ($row['type'] === 'out_usage'): ?>
                                    <span
                                        class="px-2 py-0.5 text-xs font-semibold bg-blue-50 text-blue-700 rounded-full border border-blue-200">Pakai</span>
                                <?php else: ?>
                                    <span
                                        class="px-2 py-0.5 text-xs font-semibold bg-amber-50 text-amber-700 rounded-full border border-amber-200">Rusak</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-gray-800">
                                <?= number_format($row['quantity']) ?> <span
                                    class="text-xs font-normal text-gray-400"><?= htmlspecialchars($row['unit']) ?></span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate"
                                title="<?= htmlspecialchars($row['description']) ?>">
                                <?= htmlspecialchars($row['description'] ?: '-') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= htmlspecialchars($row['user_name']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>