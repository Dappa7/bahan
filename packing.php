<?php
$pageTitle = 'Data Packing';
$pageHeader = 'Data Packing Barang Produksi';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
$role = Auth::getRole();
$db = Database::connect();

// ----------------------------------------------------
// 1. POST HANDLER FOR ADDING NEW PACKING RECORD
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role === 'supervisor') {
        Auth::setFlashError("Supervisor tidak diizinkan menambah data packing.");
        header("Location: packing.php");
        exit;
    }

    $quantity = (int) ($_POST['quantity'] ?? 0);
    $shift = trim($_POST['shift'] ?? '');
    $packing_date = trim($_POST['packing_date'] ?? '');

    if ($quantity <= 0 || !in_array($shift, ['1', '2', '3']) || $packing_date === '') {
        Auth::setFlashError("Semua form wajib diisi dengan benar.");
    } else {
        try {
            $db->beginTransaction();

            // Generate unique packing code: PCK-YYYYMMDD-XXXX
            $dateString = date('Ymd', strtotime($packing_date));
            $randomSuffix = sprintf('%04d', rand(0, 9999));
            $packing_code = "PCK-{$dateString}-{$randomSuffix}";

            // Insert into DB
            $stmt = $db->prepare("
                INSERT INTO packing (packing_code, quantity, shift, packing_date, user_id) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $packing_code,
                $quantity,
                $shift,
                $packing_date,
                Auth::getUserId()
            ]);

            $db->commit();
            Auth::setFlashSuccess("Data packing {$packing_code} berhasil ditambahkan.");
        } catch (Exception $e) {
            $db->rollBack();
            Auth::setFlashError("Gagal menyimpan data packing: " . $e->getMessage());
        }
    }
    header("Location: packing.php");
    exit;
}

// ----------------------------------------------------
// 2. QUERY STATISTICS & CHART DATA (7 DAYS TREND)
// ----------------------------------------------------
// Calculate stats:
// Total packing today
$totalPackingToday = $db->query("SELECT SUM(quantity) FROM packing WHERE packing_date = CURDATE()")->fetchColumn() ?? 0;
// Total packing past 7 days
$totalPackingWeek = $db->query("SELECT SUM(quantity) FROM packing WHERE packing_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)")->fetchColumn() ?? 0;
// Daily average packing
$avgPacking = $totalPackingWeek / 7;

// Gather 7 days chart data by shift
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartData[$date] = [
        'label' => date('d M', strtotime($date)),
        'shift1' => 0,
        'shift2' => 0,
        'shift3' => 0
    ];
}

$stmtChart = $db->prepare("
    SELECT packing_date, shift, SUM(quantity) as total_qty
    FROM packing
    WHERE packing_date >= :start_date
    GROUP BY packing_date, shift
");
$startDateChart = date('Y-m-d', strtotime("-6 days"));
$stmtChart->execute([':start_date' => $startDateChart]);
$rows = $stmtChart->fetchAll();

foreach ($rows as $row) {
    $date = $row['packing_date'];
    $sh = $row['shift'];
    if (isset($chartData[$date])) {
        if ($sh === '1') {
            $chartData[$date]['shift1'] = (int)$row['total_qty'];
        } elseif ($sh === '2') {
            $chartData[$date]['shift2'] = (int)$row['total_qty'];
        } elseif ($sh === '3') {
            $chartData[$date]['shift3'] = (int)$row['total_qty'];
        }
    }
}

$labels = [];
$shift1Data = [];
$shift2Data = [];
$shift3Data = [];
foreach ($chartData as $data) {
    $labels[] = $data['label'];
    $shift1Data[] = $data['shift1'];
    $shift2Data[] = $data['shift2'];
    $shift3Data[] = $data['shift3'];
}

// ----------------------------------------------------
// 3. READ DATA & APPLY FILTERS
// ----------------------------------------------------
$search = trim($_GET['search'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');

$query = "
    SELECT p.*, u.name as user_name
    FROM packing p
    JOIN users u ON p.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $query .= " AND p.packing_code LIKE ?";
    $params[] = "%$search%";
}

if ($startDate !== '') {
    $query .= " AND p.packing_date >= ?";
    $params[] = $startDate;
}

if ($endDate !== '') {
    $query .= " AND p.packing_date <= ?";
    $params[] = $endDate;
}

$query .= " ORDER BY p.packing_date DESC, p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$packingRecords = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Premium Visual Dashboard Statistics and Chart -->
<!-- Stats Cards Grid -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <!-- Stats Card 1: Today -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center justify-between h-28">
        <div class="flex items-center">
            <div class="p-3.5 bg-blue-50 text-blue-900 rounded-xl mr-4">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Packing Hari Ini</p>
                <h3 class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($totalPackingToday) ?> <span class="text-xs font-normal text-gray-400">Doos</span></h3>
                <p class="text-xs text-gray-500 mt-0.5">Tanggal: <?= date('d M Y') ?></p>
            </div>
        </div>
    </div>

    <!-- Stats Card 2: 7 Days Total -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center justify-between h-28">
        <div class="flex items-center">
            <div class="p-3.5 bg-blue-50 text-blue-900 rounded-xl mr-4">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Total Packing 1 Minggu</p>
                <h3 class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($totalPackingWeek) ?> <span class="text-xs font-normal text-gray-400">Doos</span></h3>
            </div>
        </div>
    </div>

    <!-- Stats Card 3: Daily Average -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center justify-between h-28">
        <div class="flex items-center">
            <div class="p-3.5 bg-indigo-50 text-indigo-900 rounded-xl mr-4">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                </svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Rata-rata Harian</p>
                <h3 class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($avgPacking, 1) ?> <span class="text-xs font-normal text-gray-400">Doos</span></h3>
            </div>
        </div>
    </div>
</div>



<!-- Filter and Action Toolbar -->
<div class="mb-6 bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
    <form method="GET" action="packing.php" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <!-- Search -->
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Pencarian</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </span>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                    class="block w-full pl-9 pr-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition shadow-inner"
                    placeholder="Kode Packing...">
            </div>
        </div>

        <!-- Start Date -->
        <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Dari Tanggal</label>
            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>"
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 transition shadow-inner">
        </div>

        <!-- End Date -->
        <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Sampai Tanggal</label>
            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>"
                class="block w-full px-3 py-2 bg-slate-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 transition shadow-inner">
        </div>

        <!-- Filter Actions -->
        <div class="md:col-span-4 flex flex-col sm:flex-row sm:justify-between items-center space-y-2 sm:space-y-0 pt-2 border-t border-gray-100">
            <div class="flex space-x-2">
                <button type="submit"
                    class="py-2 px-4 bg-slate-800 hover:bg-slate-950 text-white rounded-xl text-xs font-semibold shadow transition-all">
                    Terapkan Filter
                </button>
                <?php if ($search !== '' || $startDate !== '' || $endDate !== ''): ?>
                    <a href="packing.php"
                        class="py-2 px-4 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs font-semibold transition">
                        Reset
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($role === 'admin' || $role === 'operator'): ?>
                <!-- Green Button trigger (warna hijau seperti di catat transaksi baru pada menu transaksi) -->
                <button type="button" onclick="openCreateModal()"
                    class="w-full sm:w-auto flex items-center justify-center space-x-2 py-2 px-5 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Tambahkan Data Packing</span>
                </button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Table Section -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (empty($packingRecords)): ?>
        <div class="text-center py-12 text-gray-400">
            <svg class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
            <p class="text-lg font-semibold">Data Packing tidak ditemukan</p>
            <p class="text-sm">Silakan ubah filter pencarian Anda.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">Tanggal</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-40">Kode Packing</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">Shift</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-36">Jumlah Packing</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-44">Operator</th>
                        <?php if ($role === 'admin' || $role === 'operator'): ?>
                            <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-28">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <?php foreach ($packingRecords as $row): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?= date('d/m/Y', strtotime($row['packing_date'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-700">
                                <?= htmlspecialchars($row['packing_code']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <?php if ($row['shift'] === '1'): ?>
                                    <span class="px-2.5 py-1 text-xs font-semibold bg-blue-50 text-blue-700 rounded-full border border-blue-200">Shift 1 (Pagi)</span>
                                <?php elseif ($row['shift'] === '2'): ?>
                                    <span class="px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-700 rounded-full border border-amber-200">Shift 2 (Sore)</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded-full border border-gray-300">Shift 3 (Malam)</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-gray-800">
                                <?= number_format($row['quantity']) ?> <span class="text-xs font-normal text-gray-400">Doos</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= htmlspecialchars($row['user_name']) ?>
                            </td>
                            <?php if ($role === 'admin' || $role === 'operator'): ?>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                    <div class="flex items-center justify-center space-x-1.5">
                                        <!-- Navy / Blue Edit Button -->
                                        <a href="packing-edit.php?id=<?= $row['id'] ?>"
                                            class="p-1.5 text-blue-900 hover:text-blue-950 hover:bg-blue-50 rounded-lg transition"
                                            title="Ubah Data Packing">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z">
                                                </path>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- CREATE PACKING RECORD MODAL -->
<?php if ($role === 'admin' || $role === 'operator'): ?>
    <div id="createPackingModal" class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm border border-gray-100 overflow-hidden transform transition-all">
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-slate-50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-gray-800 text-base">Tambahkan Data Packing</h3>
                <button onclick="closeCreateModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Form (Only Quantity, Date, and Shift) -->
            <form action="packing.php" method="POST" class="p-6 space-y-4">
                <!-- Quantity (Jumlah Packing Doos) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Packing (Doos)</label>
                    <input type="number" name="quantity" min="1" required placeholder="Masukkan jumlah doos..."
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>

                <!-- Shift -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Shift Kerja</label>
                    <select name="shift" required class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <option value="1">Shift 1 (Pagi)</option>
                        <option value="2">Shift 2 (Sore)</option>
                        <option value="3">Shift 3 (Malam)</option>
                    </select>
                </div>

                <!-- Packing Date (Hari yang kita tentukan) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Packing</label>
                    <input type="date" name="packing_date" value="<?= date('Y-m-d') ?>" required
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>

                <!-- Modal Footer Buttons (Submit styled Navy Blue) -->
                <div class="pt-4 flex justify-end space-x-3 border-t border-gray-100">
                    <button type="button" onclick="closeCreateModal()"
                        class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold transition">
                        Tambahkan Data Packing
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Modal JavaScript -->
<script>
    <?php if ($role === 'admin' || $role === 'operator'): ?>
    function openCreateModal() {
        document.getElementById('createPackingModal').classList.remove('hidden');
    }
    function closeCreateModal() {
        document.getElementById('createPackingModal').classList.add('hidden');
    }
    <?php endif; ?>
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
