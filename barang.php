<?php
$pageTitle = 'Persediaan Barang';
$pageHeader = 'Persediaan Bahan Penunjang';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
$db = Database::connect();
$role = Auth::getRole();

// Proses form submit (Tambah, Edit, Hapus) - cuma bisa Admin & Operator
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. TAMBAH BARANG
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        if ($role === 'supervisor') {
            Auth::setFlashError("Supervisor tidak memiliki izin untuk menambah barang.");
            header("Location: barang.php");
            exit;
        }

        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $min_stock = (int) ($_POST['min_stock'] ?? 5);
        $unit = trim($_POST['unit'] ?? '');
        $initial_stock = (int) ($_POST['initial_stock'] ?? 0);

        if ($code === '' || $name === '' || $unit === '') {
            Auth::setFlashError("Kode, Nama, dan Satuan wajib diisi.");
        } else {
            try {
                // Cek apakah kodenya udah ada
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM items WHERE code = ?");
                $stmtCheck->execute([$code]);
                if ($stmtCheck->fetchColumn() > 0) {
                    Auth::setFlashError("Kode barang '$code' sudah terdaftar.");
                } else {
                    $db->beginTransaction();

                    // Masukin data barang baru
                    $stmt = $db->prepare("INSERT INTO items (code, name, description, stock, min_stock, unit) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$code, $name, $description, $initial_stock, $min_stock, $unit]);
                    $itemId = $db->lastInsertId();

                    // Kalau stok awal > 0, bikin transaksi masuk otomatis
                    if ($initial_stock > 0) {
                        $trxCode = 'TRX-IN-' . date('Ymd') . '-' . sprintf('%04d', rand(0, 9999));
                        $stmtTrx = $db->prepare("INSERT INTO transactions (transaction_code, item_id, type, quantity, description, user_id, transaction_date) VALUES (?, ?, 'in', ?, ?, ?, ?)");
                        $stmtTrx->execute([$trxCode, $itemId, $initial_stock, 'Stok awal barang baru', Auth::getUserId(), date('Y-m-d')]);
                    }

                    $db->commit();
                    Auth::setFlashSuccess("Barang '$name' berhasil ditambahkan.");
                }
            } catch (\PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                Auth::setFlashError("Gagal menambahkan barang: " . $e->getMessage());
            }
        }
        header("Location: barang.php");
        exit;
    }

    // 2. EDIT BARANG (Mengubah detail & Minimum Stock)
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        if ($role === 'supervisor') {
            Auth::setFlashError("Supervisor tidak memiliki izin untuk mengedit barang.");
            header("Location: barang.php");
            exit;
        }

        $id = (int) $_POST['id'];
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $min_stock = (int) ($_POST['min_stock'] ?? 5);
        $unit = trim($_POST['unit'] ?? '');

        if ($name === '' || $unit === '') {
            Auth::setFlashError("Nama dan Satuan wajib diisi.");
        } else {
            try {
                $stmt = $db->prepare("UPDATE items SET name = ?, description = ?, min_stock = ?, unit = ? WHERE id = ?");
                $stmt->execute([$name, $description, $min_stock, $unit, $id]);
                Auth::setFlashSuccess("Detail barang berhasil diperbarui.");
            } catch (\PDOException $e) {
                Auth::setFlashError("Gagal memperbarui barang: " . $e->getMessage());
            }
        }
        header("Location: barang.php");
        exit;
    }

    // 3. HAPUS BARANG (Hanya Admin)
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        if ($role !== 'admin') {
            Auth::setFlashError("Hanya administrator yang dapat menghapus barang.");
            header("Location: barang.php");
            exit;
        }

        $id = (int) $_POST['id'];
        try {
            // Hapus barang (transaksi terkait ikut kehapus karena FOREIGN KEY)
            $stmt = $db->prepare("DELETE FROM items WHERE id = ?");
            $stmt->execute([$id]);
            Auth::setFlashSuccess("Barang berhasil dihapus.");
        } catch (\PDOException $e) {
            Auth::setFlashError("Gagal menghapus barang: " . $e->getMessage());
        }
        header("Location: barang.php");
        exit;
    }
}

// Ambil parameter pencarian & filter
$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? '');

// Susun query pencarian
$query = "SELECT * FROM items WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (code LIKE ? OR name LIKE ? OR description LIKE ?)";
    $searchWildcard = "%$search%";
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
}

if ($filter === 'low_stock') {
    $query .= " AND stock <= min_stock";
}

$query .= " ORDER BY code ASC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$items = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Header Toolbar -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
    <!-- Search and Filter Form -->
    <form method="GET" action="barang.php"
        class="flex flex-col sm:flex-row items-stretch sm:items-center space-y-2 sm:space-y-0 sm:space-x-3 w-full md:max-w-2xl">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </span>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                class="block w-full pl-10 pr-3 py-2 bg-white border border-gray-200 rounded-xl text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all shadow-sm"
                placeholder="Cari berdasarkan kode, nama, deskripsi...">
        </div>

        <select name="filter" onchange="this.form.submit()"
            class="py-2 pl-3 pr-8 bg-white border border-gray-200 rounded-xl text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition shadow-sm">
            <option value="">Semua Status Stok</option>
            <option value="low_stock" <?= $filter === 'low_stock' ? 'selected' : '' ?>>Stok Menipis (≤ Min)</option>
        </select>

        <?php if ($search !== '' || $filter !== ''): ?>
            <a href="barang.php"
                class="py-2 px-4 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold text-center transition">
                Reset
            </a>
        <?php endif; ?>
    </form>

    <!-- Create Button (Restricted to Admin & Operator) -->
    <?php if ($role === 'admin' || $role === 'operator'): ?>
        <button onclick="openCreateModal()"
            class="flex items-center justify-center space-x-2 py-2 px-4 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold shadow-md transition-all">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            <span>Tambah Barang</span>
        </button>
    <?php endif; ?>
</div>

<!-- Items Table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (empty($items)): ?>
        <div class="text-center py-12 text-gray-400">
            <svg class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
            <p class="text-lg font-semibold">Barang tidak ditemukan</p>
            <p class="text-sm">Silakan ubah kata kunci pencarian Anda atau tambahkan barang baru.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">
                            Kode</th>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama
                            Barang</th>
                        <th scope="col"
                            class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            Deskripsi</th>
                        <th scope="col"
                            class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">
                            Stok</th>
                        <th scope="col"
                            class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider w-24">
                            Stok Min</th>
                        <th scope="col"
                            class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-20">
                            Satuan</th>
                        <th scope="col"
                            class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-40">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <?php foreach ($items as $item): ?>
                        <?php
                        $isLow = $item['stock'] <= $item['min_stock'];
                        ?>
                        <tr class="hover:bg-slate-50 transition-colors <?= $isLow ? 'bg-red-50/10' : '' ?>">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-700">
                                <?= htmlspecialchars($item['code']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($item['name']) ?></div>
                                <?php if ($isLow): ?>
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 mt-1 rounded-full text-xs font-bold bg-red-100 text-red-800 border border-red-200 animate-pulse">
                                        Stok Menipis
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate">
                                <?= htmlspecialchars($item['description'] ?: '-') ?>
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold <?= $isLow ? 'text-red-600' : 'text-gray-800' ?>">
                                <?= number_format($item['stock']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-gray-500">
                                <?= number_format($item['min_stock']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-600">
                                <span
                                    class="px-2 py-1 bg-slate-100 rounded text-xs font-semibold"><?= htmlspecialchars($item['unit']) ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center space-x-2">
                                    <!-- Stock Card Link -->
                                    <a href="barang-detail.php?id=<?= $item['id'] ?>"
                                        class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition"
                                        title="Kartu Stok / Detail">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                            </path>
                                        </svg>
                                    </a>

                                    <?php if ($role === 'admin' || $role === 'operator'): ?>
                                        <!-- Edit button -->
                                        <button onclick='openEditModal(<?= json_encode($item) ?>)'
                                            class="p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition"
                                            title="Edit Barang / Min Stock">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z">
                                                </path>
                                            </svg>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($role === 'admin'): ?>
                                        <!-- Delete button -->
                                        <button
                                            onclick="openDeleteModal(<?= $item['id'] ?>, '<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>')"
                                            class="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus Barang">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                </path>
                                            </svg>
                                        </button>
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

<!-- MODALS -->

<?php if ($role === 'admin' || $role === 'operator'): ?>
    <!-- 1. TAMBAH BARANG MODAL -->
    <div id="createModal" class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
        <div
            class="bg-white rounded-2xl shadow-xl w-full max-w-md border border-gray-100 overflow-hidden transform transition-all">
            <div class="px-6 py-4 bg-slate-50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-gray-800 text-lg">Tambah Barang Penunjang</h3>
                <button onclick="closeCreateModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>
            <form action="barang.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="create">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kode Barang</label>
                    <input type="text" name="code" required placeholder="Contoh: BPN-006"
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Barang</label>
                    <input type="text" name="name" required placeholder="Nama bahan Penunjang..."
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" placeholder="Deskripsi barang..."
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Stok Awal</label>
                        <input type="number" name="initial_stock" min="0" value="0"
                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Batas Minimum</label>
                        <input type="number" name="min_stock" min="0" value="5" required
                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Satuan</label>
                    <input type="text" name="unit" required placeholder="Contoh: Pcs, Roll, Kg, Liter"
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>

                <div class="pt-4 flex justify-end space-x-3 border-t border-gray-100">
                    <button type="button" onclick="closeCreateModal()"
                        class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold transition">
                        Simpan Barang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2. EDIT BARANG MODAL -->
    <div id="editModal" class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
        <div
            class="bg-white rounded-2xl shadow-xl w-full max-w-md border border-gray-100 overflow-hidden transform transition-all">
            <div class="px-6 py-4 bg-slate-50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-gray-800 text-lg">Edit Barang & Batas Minimum</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>
            <form action="barang.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit_id" name="id">

                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-1">Kode Barang (Tidak dapat diubah)</label>
                    <input type="text" id="edit_code" disabled
                        class="w-full px-3 py-2 border border-gray-200 bg-gray-100 text-gray-400 rounded-xl text-sm cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Barang</label>
                    <input type="text" id="edit_name" name="name" required
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea id="edit_description" name="description" rows="2"
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Batas Minimum Stok</label>
                        <input type="number" id="edit_min_stock" name="min_stock" min="0" required
                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Satuan</label>
                        <input type="text" id="edit_unit" name="unit" required
                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    </div>
                </div>

                <div class="pt-4 flex justify-end space-x-3 border-t border-gray-100">
                    <button type="button" onclick="closeEditModal()"
                        class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($role === 'admin'): ?>
    <!-- 3. HAPUS BARANG MODAL -->
    <div id="deleteModal" class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
        <div
            class="bg-white rounded-2xl shadow-xl w-full max-w-sm border border-gray-100 overflow-hidden transform transition-all">
            <div class="p-6 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 text-red-600 mb-4">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                        </path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800 mb-2">Hapus Barang?</h3>
                <p class="text-sm text-gray-500 mb-6">Apakah Anda yakin ingin menghapus barang <span id="delete_item_name"
                        class="font-bold text-gray-700"></span>? Semua transaksi yang berhubungan dengan barang ini juga
                    akan terhapus!</p>

                <form action="barang.php" method="POST" class="flex space-x-3">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" id="delete_id" name="id">
                    <button type="button" onclick="closeDeleteModal()"
                        class="flex-1 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-green-700 rounded-xl text-sm font-semibold transition shadow-md">
                        Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Javascript Modal Handlers -->
<script>
    function openCreateModal() {
        document.getElementById('createModal').classList.remove('hidden');
    }
    function closeCreateModal() {
        document.getElementById('createModal').classList.add('hidden');
    }

    function openEditModal(item) {
        document.getElementById('edit_id').value = item.id;
        document.getElementById('edit_code').value = item.code;
        document.getElementById('edit_name').value = item.name;
        document.getElementById('edit_description').value = item.description || '';
        document.getElementById('edit_min_stock').value = item.min_stock;
        document.getElementById('edit_unit').value = item.unit;
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    function openDeleteModal(id, name) {
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_item_name').innerText = name;
        document.getElementById('deleteModal').classList.remove('hidden');
    }
    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>