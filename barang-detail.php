<?php
$pageTitle = 'Kartu Stok Barang';
$pageHeader = 'Kartu Stok Bahan Penolong';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
$db = Database::connect();

$id = (int)($_GET['id'] ?? 0);

// Fetch item details
$stmtItem = $db->prepare("SELECT * FROM items WHERE id = ? LIMIT 1");
$stmtItem->execute([$id]);
$item = $stmtItem->fetch();

if (!$item) {
    Auth::setFlashError("Barang tidak ditemukan.");
    header("Location: barang.php");
    exit;
}

// Fetch all transactions for running balance calculation (oldest to newest)
$stmtTrx = $db->prepare("
    SELECT t.*, u.name as user_name 
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.item_id = ?
    ORDER BY t.transaction_date ASC, t.created_at ASC
");
$stmtTrx->execute([$id]);
$transactionsAsc = $stmtTrx->fetchAll();

// Calculate running balance chronologically
$runningBalance = 0;
$ledger = [];
foreach ($transactionsAsc as $trx) {
    if ($trx['type'] === 'in') {
        $runningBalance += $trx['quantity'];
        $qtyIn = $trx['quantity'];
        $qtyOut = 0;
    } else {
        $runningBalance -= $trx['quantity'];
        $qtyIn = 0;
        $qtyOut = $trx['quantity'];
    }
    
    $ledger[] = [
        'id' => $trx['id'],
        'transaction_code' => $trx['transaction_code'],
        'transaction_date' => $trx['transaction_date'],
        'type' => $trx['type'],
        'qty_in' => $qtyIn,
        'qty_out' => $qtyOut,
        'balance' => $runningBalance,
        'description' => $trx['description'],
        'user_name' => $trx['user_name']
    ];
}

// Reverse ledger for display (newest first)
$ledgerDesc = array_reverse($ledger);

include __DIR__ . '/includes/header.php';
?>

<!-- Back Button and Title -->
<div class="mb-6">
    <a href="barang.php" class="inline-flex items-center text-sm font-semibold text-primary-600 hover:text-primary-800 transition">
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
        </svg>
        Kembali ke Daftar Barang
    </a>
</div>

<!-- Item Summary Card -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Main details -->
        <div class="md:col-span-2 border-r border-gray-100 pr-6">
            <div class="flex items-center space-x-3 mb-2">
                <span class="px-2.5 py-1 text-xs font-bold bg-slate-100 text-slate-800 rounded-lg uppercase border border-slate-200">
                    <?= htmlspecialchars($item['code']) ?>
                </span>
                <?php if ($item['stock'] <= $item['min_stock']): ?>
                    <span class="px-2.5 py-1 text-xs font-bold bg-red-100 text-red-700 rounded-lg uppercase border border-red-200 animate-pulse">
                        Peringatan: Stok Menipis!
                    </span>
                <?php endif; ?>
            </div>
            <h2 class="text-2xl font-bold text-gray-800 mb-2"><?= htmlspecialchars($item['name']) ?></h2>
            <p class="text-sm text-gray-500 mb-4"><?= htmlspecialchars($item['description'] ?: 'Tidak ada deskripsi.') ?></p>
            <p class="text-xs text-gray-400">Terakhir diperbarui: <?= date('d/m/Y H:i', strtotime($item['updated_at'])) ?></p>
        </div>

        <!-- Inventory Stats -->
        <div class="flex flex-col justify-center pl-0 md:pl-6 space-y-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500 font-medium">Stok Saat Ini:</span>
                <span class="text-2xl font-black <?= $item['stock'] <= $item['min_stock'] ? 'text-red-600' : 'text-gray-800' ?>">
                    <?= number_format($item['stock']) ?> <span class="text-sm font-semibold text-gray-500"><?= htmlspecialchars($item['unit']) ?></span>
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500 font-medium">Batas Minimum:</span>
                <span class="text-md font-bold text-gray-700">
                    <?= number_format($item['min_stock']) ?> <span class="text-xs text-gray-400"><?= htmlspecialchars($item['unit']) ?></span>
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500 font-medium">Satuan:</span>
                <span class="px-2.5 py-1 bg-slate-100 rounded-lg text-xs font-semibold text-slate-700 border border-slate-200">
                    <?= htmlspecialchars($item['unit']) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Ledger / Stock Card Table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-bold text-gray-800">Buku Besar / Kartu Stok</h3>
        <span class="text-xs text-gray-500 font-medium">Diurutkan berdasarkan transaksi terbaru</span>
    </div>

    <?php if (empty($ledgerDesc)): ?>
        <div class="text-center py-12 text-gray-400">
            <svg class="h-12 w-12 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <p>Belum ada riwayat transaksi untuk barang ini.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">Tanggal</th>
                        <th scope="col" class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider w-40">Kode TRX</th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">Tipe</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">Masuk (+)</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">Keluar (-)</th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">Saldo</th>
                        <th scope="col" class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Keterangan</th>
                        <th scope="col" class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">Operator</th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-16">PDF</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <?php foreach ($ledgerDesc as $row): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?= date('d/m/Y', strtotime($row['transaction_date'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-700">
                                <?= htmlspecialchars($row['transaction_code']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <?php if ($row['type'] === 'in'): ?>
                                    <span class="px-2 py-0.5 text-xs font-semibold bg-green-50 text-green-700 rounded-full border border-green-200">Penerimaan</span>
                                <?php elseif ($row['type'] === 'out_usage'): ?>
                                    <span class="px-2 py-0.5 text-xs font-semibold bg-blue-50 text-blue-700 rounded-full border border-blue-200">Pemakaian</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 text-xs font-semibold bg-amber-50 text-amber-700 rounded-full border border-amber-200">Rusak</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-green-600 font-semibold">
                                <?= $row['qty_in'] > 0 ? '+' . number_format($row['qty_in']) : '-' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-blue-600 font-semibold">
                                <?= $row['qty_out'] > 0 ? '-' . number_format($row['qty_out']) : '-' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-black text-gray-800">
                                <?= number_format($row['balance']) ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate" title="<?= htmlspecialchars($row['description']) ?>">
                                <?= htmlspecialchars($row['description'] ?: '-') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 truncate">
                                <?= htmlspecialchars($row['user_name']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <a href="transaksi-pdf.php?id=<?= $row['id'] ?>" target="_blank" class="p-1 text-red-600 hover:bg-red-50 rounded-lg transition inline-block">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
