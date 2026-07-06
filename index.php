<?php
$pageTitle = 'Dashboard';
$pageHeader = 'Dashboard';
$hideGlobalWarning = true; // Sembunyikan peringatan header umum soalnya udah kita tampilin detail di dashboard

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
$db = Database::connect();

// 1. Kueri buat ngitung statistik
$totalItems = $db->query("SELECT COUNT(*) FROM items")->fetchColumn();
$totalStock = $db->query("SELECT SUM(stock) FROM items")->fetchColumn() ?? 0;
$lowStockCount = $db->query("SELECT COUNT(*) FROM items WHERE stock <= min_stock")->fetchColumn();
$totalTransactions = $db->query("SELECT COUNT(*) FROM transactions")->fetchColumn();

// 2. Ambil daftar barang yang stoknya menipis
$stmtLow = $db->query("SELECT * FROM items WHERE stock <= min_stock ORDER BY stock ASC LIMIT 10");
$lowStockItems = $stmtLow->fetchAll();

// 3. Ambil transaksi terbaru
$stmtRecent = $db->query("
    SELECT t.*, i.name as item_name, i.unit, u.name as user_name 
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC LIMIT 5
");
$recentTransactions = $stmtRecent->fetchAll();

// 4. Data grafik: Stok masuk vs keluar 7 hari terakhir
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartData[$date] = [
        'label' => date('d M', strtotime($date)),
        'in' => 0,
        'out' => 0
    ];
}

$stmtChart = $db->prepare("
    SELECT transaction_date,
           SUM(CASE WHEN type = 'in' THEN quantity ELSE 0 END) as total_in,
           SUM(CASE WHEN type IN ('out_usage', 'out_damaged') THEN quantity ELSE 0 END) as total_out
    FROM transactions
    WHERE transaction_date >= :start_date
    GROUP BY transaction_date
");
$startDate = date('Y-m-d', strtotime("-6 days"));
$stmtChart->execute([':start_date' => $startDate]);
$rows = $stmtChart->fetchAll();

foreach ($rows as $row) {
    $date = $row['transaction_date'];
    if (isset($chartData[$date])) {
        $chartData[$date]['in'] = (int)$row['total_in'];
        $chartData[$date]['out'] = (int)$row['total_out'];
    }
}

$labels = [];
$ins = [];
$outs = [];
foreach ($chartData as $data) {
    $labels[] = $data['label'];
    $ins[] = $data['in'];
    $outs[] = $data['out'];
}

// 5. Data grafik: Packing 7 hari terakhir by shift
$packingChartData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $packingChartData[$date] = [
        'label' => date('d M', strtotime($date)),
        'shift1' => 0,
        'shift2' => 0,
        'shift3' => 0
    ];
}

$stmtPackingChart = $db->prepare("
    SELECT packing_date, shift, SUM(quantity) as total_qty
    FROM packing
    WHERE packing_date >= :start_date
    GROUP BY packing_date, shift
");
$startDatePacking = date('Y-m-d', strtotime("-6 days"));
$stmtPackingChart->execute([':start_date' => $startDatePacking]);
$packingRows = $stmtPackingChart->fetchAll();

foreach ($packingRows as $row) {
    $date = $row['packing_date'];
    $sh = $row['shift'];
    if (isset($packingChartData[$date])) {
        if ($sh === '1') {
            $packingChartData[$date]['shift1'] = (int)$row['total_qty'];
        } elseif ($sh === '2') {
            $packingChartData[$date]['shift2'] = (int)$row['total_qty'];
        } elseif ($sh === '3') {
            $packingChartData[$date]['shift3'] = (int)$row['total_qty'];
        }
    }
}

$packingLabels = [];
$packingShift1 = [];
$packingShift2 = [];
$packingShift3 = [];
$packingTotals = [];
foreach ($packingChartData as $data) {
    $packingLabels[] = $data['label'];
    $packingShift1[] = $data['shift1'];
    $packingShift2[] = $data['shift2'];
    $packingShift3[] = $data['shift3'];
    $packingTotals[] = $data['shift1'] + $data['shift2'] + $data['shift3'];
}

include __DIR__ . '/includes/header.php';
?>

<!-- Info Cards Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Items -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center">
        <div class="p-3 bg-blue-50 text-blue-500 rounded-xl mr-4">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500">Jenis Barang</p>
            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($totalItems) ?> <span class="text-xs font-normal text-gray-400">item</span></h3>
        </div>
    </div>

    <!-- Total Stock -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center">
        <div class="p-3 bg-green-50 text-green-500 rounded-xl mr-4">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
            </svg>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500">Total Stok Fisik</p>
            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($totalStock) ?></h3>
        </div>
    </div>

    <!-- Low Stock -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center">
        <div class="p-3 bg-red-50 text-red-500 rounded-xl mr-4">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500">Stok Menipis</p>
            <h3 class="text-2xl font-bold text-gray-800 mt-1">
                <?= number_format($lowStockCount) ?>
                <?php if ($lowStockCount > 0): ?>
                    <span class="text-xs text-red-600 bg-red-100 font-bold px-2 py-0.5 rounded-full ml-1 animate-pulse">Butuh Order</span>
                <?php endif; ?>
            </h3>
        </div>
    </div>

    <!-- Total Transactions -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center">
        <div class="p-3 bg-purple-50 text-purple-500 rounded-xl mr-4">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
            </svg>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500">Total Transaksi</p>
            <h3 class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($totalTransactions) ?> <span class="text-xs font-normal text-gray-400">log</span></h3>
        </div>
    </div>
</div>

<!-- Charts & Low Stock Alerts Section -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    <!-- Combined Chart Card (lebar 2/3) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 lg:col-span-2">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-lg font-bold text-gray-800">Grafik Transaksi & Packing (7 Hari Terakhir)</h3>
                <p class="text-xs text-gray-400">Total kuantitas barang masuk, keluar (pakai/rusak), dan hasil packing per hari</p>
            </div>
            <span class="text-xs bg-blue-50 text-blue-900 font-semibold px-2.5 py-1 rounded-lg">Realtime</span>
        </div>
        <div class="relative h-72">
            <canvas id="combinedDashboardChart"></canvas>
        </div>
    </div>

    <!-- Kotak peringatan stok menipis (lebar 1/3) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-3">
            <h3 class="text-lg font-bold text-gray-800">Daftar Stok Menipis</h3>
            <span class="text-xs font-semibold px-2 py-1 bg-red-100 text-red-700 rounded-full"><?= $lowStockCount ?> Item</span>
        </div>
        
        <?php if (empty($lowStockItems)): ?>
            <div class="flex flex-col items-center justify-center h-48 text-center text-gray-400">
                <svg class="h-10 w-10 text-green-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-sm">Semua stok aman & mencukupi.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4 max-h-64 overflow-y-auto pr-1">
                <?php foreach ($lowStockItems as $item): ?>
                    <div class="flex items-center justify-between p-3 bg-red-50/50 hover:bg-red-50 rounded-xl transition border border-red-100/50">
                        <div class="min-w-0 flex-1 mr-3">
                            <p class="text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($item['name']) ?></p>
                            <p class="text-xs text-gray-500">Kode: <?= htmlspecialchars($item['code']) ?> | Unit: <?= htmlspecialchars($item['unit']) ?></p>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <p class="text-sm font-bold text-red-600">Stok: <?= $item['stock'] ?></p>
                            <p class="text-xs text-slate-500">Min: <?= $item['min_stock'] ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-4 border-t border-gray-100 pt-3 text-center">
                <a href="barang.php?filter=low_stock" class="text-xs font-bold text-primary-600 hover:text-primary-800 uppercase tracking-wide">
                    Kelola Semua Peringatan &rarr;
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Transactions Section (lebar penuh) -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
        <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-3">
            <h3 class="text-lg font-bold text-gray-800">5 Transaksi Terakhir</h3>
            <?php if (Auth::isAdmin() || Auth::isOperator()): ?>
                <a href="transaksi.php" class="text-xs font-bold text-primary-600 hover:text-primary-800 uppercase tracking-wide">
                    Lihat Semua Transaksi &rarr;
                </a>
            <?php else: ?>
                <a href="laporan.php" class="text-xs font-bold text-primary-600 hover:text-primary-800 uppercase tracking-wide">
                    Lihat Semua Laporan &rarr;
                </a>
            <?php endif; ?>
        </div>

        <?php if (empty($recentTransactions)): ?>
            <div class="text-center py-8 text-gray-400">
                <p>Belum ada data transaksi yang tercatat.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Kode TRX</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama Barang</th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Tipe</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Jumlah</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Operator</th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        <?php foreach ($recentTransactions as $trx): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?= date('d/m/Y', strtotime($trx['transaction_date'])) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-700">
                                    <?= htmlspecialchars($trx['transaction_code']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800 font-medium">
                                    <?= htmlspecialchars($trx['item_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <?php if ($trx['type'] === 'in'): ?>
                                        <span class="px-2.5 py-1 text-xs font-semibold bg-green-50 text-green-700 rounded-full border border-green-200">Penerimaan</span>
                                    <?php elseif ($trx['type'] === 'out_usage'): ?>
                                        <span class="px-2.5 py-1 text-xs font-semibold bg-blue-50 text-blue-700 rounded-full border border-blue-200">Pemakaian</span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-700 rounded-full border border-amber-200">Rusak</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-slate-800">
                                    <?= $trx['quantity'] ?> <span class="text-xs font-normal text-gray-500"><?= htmlspecialchars($trx['unit']) ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($trx['user_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                    <div class="flex items-center justify-center space-x-2">
                                        <a href="transaksi-pdf.php?id=<?= $trx['id'] ?>" target="_blank" class="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition" title="Unduh PDF">
                                            <!-- Ikon download PDF -->
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Local Chart.js Script Connection -->
<script src="assets/js/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctxCombined = document.getElementById('combinedDashboardChart').getContext('2d');
        const combinedChart = new Chart(ctxCombined, {
            type: 'line',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: [
                    {
                        label: 'Barang Masuk',
                        data: <?= json_encode($ins) ?>,
                        borderColor: '#3b82f6', // Blue
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderWidth: 3,
                        pointBackgroundColor: '#3b82f6',
                        pointRadius: 4,
                        tension: 0.3,
                        fill: false
                    },
                    {
                        label: 'Barang Keluar (Pakai/Rusak)',
                        data: <?= json_encode($outs) ?>,
                        borderColor: '#9ca3af', // Gray
                        backgroundColor: 'rgba(156, 163, 175, 0.1)',
                        borderWidth: 3,
                        pointBackgroundColor: '#9ca3af',
                        pointRadius: 4,
                        tension: 0.3,
                        fill: false
                    },
                    {
                        label: 'Hasil Packing',
                        data: <?= json_encode($packingTotals) ?>,
                        borderColor: '#ea580c', // Orange
                        backgroundColor: 'rgba(234, 88, 12, 0.1)',
                        borderWidth: 3,
                        pointBackgroundColor: '#ea580c',
                        pointRadius: 4,
                        tension: 0.3,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            color: '#9ca3af',
                            font: {
                                family: "'Outfit', sans-serif"
                            }
                        },
                        grid: {
                            color: '#f3f4f6'
                        }
                    },
                    x: {
                        ticks: {
                            color: '#9ca3af',
                            font: {
                                family: "'Outfit', sans-serif"
                            }
                        },
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            boxWidth: 15,
                            font: {
                                family: "'Outfit', sans-serif",
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleFont: {
                            family: "'Outfit', sans-serif",
                            weight: 'bold'
                        },
                        bodyFont: {
                            family: "'Outfit', sans-serif"
                        },
                        padding: 10,
                        cornerRadius: 8
                    }
                }
            }
        });
    });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
