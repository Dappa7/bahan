<?php
$pageTitle = 'Ubah Data Packing';
$pageHeader = 'Edit Log Hasil Packing';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
$role = Auth::getRole();

// Restrict access to Admin and Operator only
if ($role !== 'admin' && $role !== 'operator') {
    Auth::setFlashError("Anda tidak memiliki akses ke halaman tersebut.");
    header("Location: packing.php");
    exit;
}

$db = Database::connect();
$id = (int) ($_GET['id'] ?? 0);

// Get current packing record
$stmt = $db->prepare("
    SELECT p.*, u.name as user_name
    FROM packing p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ? LIMIT 1
");
$stmt->execute([$id]);
$packing = $stmt->fetch();

if (!$packing) {
    Auth::setFlashError("Data packing tidak ditemukan.");
    header("Location: packing.php");
    exit;
}

// Handle Form POST for Update / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. DELETE ACTION (Styled Navy)
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        try {
            $db->beginTransaction();
            $stmtDel = $db->prepare("DELETE FROM packing WHERE id = ?");
            $stmtDel->execute([$id]);
            $db->commit();

            Auth::setFlashSuccess("Data packing " . $packing['packing_code'] . " berhasil dihapus.");
            header("Location: packing.php");
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            Auth::setFlashError("Gagal menghapus data packing: " . $e->getMessage());
            header("Location: packing-edit.php?id=" . $id);
            exit;
        }
    }

    // 2. UPDATE ACTION
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        $quantity = (int) ($_POST['quantity'] ?? 0);
        $shift = trim($_POST['shift'] ?? '');
        $packing_date = trim($_POST['packing_date'] ?? '');

        if ($quantity <= 0 || !in_array($shift, ['1', '2', '3']) || $packing_date === '') {
            Auth::setFlashError("Semua form wajib diisi dengan benar.");
        } else {
            try {
                $db->beginTransaction();
                $stmtUpdate = $db->prepare("
                    UPDATE packing 
                    SET quantity = ?, shift = ?, packing_date = ?
                    WHERE id = ?
                ");
                $stmtUpdate->execute([$quantity, $shift, $packing_date, $id]);
                $db->commit();

                Auth::setFlashSuccess("Data packing " . $packing['packing_code'] . " berhasil diperbarui.");
                header("Location: packing.php");
                exit;
            } catch (Exception $e) {
                $db->rollBack();
                Auth::setFlashError("Gagal memperbarui data packing: " . $e->getMessage());
            }
        }
        header("Location: packing-edit.php?id=" . $id);
        exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<!-- Back Link -->
<div class="mb-6">
    <a href="packing.php"
        class="inline-flex items-center text-sm font-semibold text-primary-600 hover:text-primary-800 transition">
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
        </svg>
        Kembali ke Daftar Packing
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Edit Form Card (2/3 width) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 lg:col-span-2">
        <h3 class="text-lg font-bold text-gray-800 mb-6 border-b border-gray-100 pb-3">Form Ubah Data Packing:
            <?= htmlspecialchars($packing['packing_code']) ?>
        </h3>

        <!-- Form containing Quantity, Shift, and Date -->
        <form action="packing-edit.php?id=<?= $id ?>" method="POST" class="space-y-5">
            <input type="hidden" name="action" value="update">

            <!-- Quantity -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Jumlah Packing (Doos)</label>
                <div class="relative rounded-xl">
                    <input type="number" name="quantity" min="1" value="<?= $packing['quantity'] ?>" required
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                        <span class="text-gray-400 text-sm">Doos</span>
                    </div>
                </div>
            </div>

            <!-- Shift -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Shift Kerja</label>
                <select name="shift" required class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="1" <?= $packing['shift'] === '1' ? 'selected' : '' ?>>Shift 1 (Pagi)</option>
                    <option value="2" <?= $packing['shift'] === '2' ? 'selected' : '' ?>>Shift 2 (Sore)</option>
                    <option value="3" <?= $packing['shift'] === '3' ? 'selected' : '' ?>>Shift 3 (Malam)</option>
                </select>
            </div>

            <!-- Packing Date -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Packing</label>
                <input type="date" name="packing_date" value="<?= $packing['packing_date'] ?>" required
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <!-- Action Buttons (Submit styled Navy Blue) -->
            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-gray-100">
                <a href="packing.php"
                    class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                    Batal
                </a>
                <button type="submit"
                    class="px-5 py-2.5 bg-gray-500 hover:bg-gray-600 text-gray-950 rounded-xl text-sm font-bold transition shadow-md">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    <!-- Danger Deletion Zone Card (1/3 width) -->
    <div class="space-y-6">
        <!-- Record Details Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-3">Detail Transaksi</h4>
            <div class="space-y-3">
                <div class="flex justify-between border-b border-gray-50 pb-2">
                    <span class="text-sm text-gray-600">Kode Packing:</span>
                    <span class="text-sm font-bold text-gray-800"><?= htmlspecialchars($packing['packing_code']) ?></span>
                </div>
                <div class="flex justify-between border-b border-gray-50 pb-2">
                    <span class="text-sm text-gray-600">Diinput Oleh:</span>
                    <span class="text-sm font-bold text-gray-800"><?= htmlspecialchars($packing['user_name']) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Waktu Input:</span>
                    <span class="text-sm font-bold text-gray-800"><?= date('d/m/Y H:i', strtotime($packing['created_at'])) ?></span>
                </div>
            </div>
        </div>

        <!-- Delete Box (Styled Red) -->
        <div class="bg-white rounded-2xl shadow-sm border border-red-100 p-6">
            <h4 class="text-sm font-bold text-red-700 mb-2">Zona Bahaya</h4>
            <p class="text-xs text-gray-500 mb-4">Menghapus data packing ini tidak bisa dibatalkan. Pastikan data yang dihapus sudah benar.</p>

            <!-- Red styled delete button -->
            <button onclick="openDeleteModal()"
                class="w-full py-2.5 px-4 bg-red-600 hover:bg-red-700 text-white border border-red-700 rounded-xl text-sm font-semibold transition shadow-md">
                Hapus Data Packing Ini
            </button>
        </div>
    </div>
</div>

<!-- DELETE CONFIRMATION MODAL -->
<div id="deletePackingModal"
    class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm border border-gray-100 overflow-hidden transform transition-all">
        <div class="p-6 text-center">
            <!-- Red icon container -->
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 text-red-600 mb-4">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                    </path>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-gray-800 mb-2">Hapus Data Packing?</h3>
            <p class="text-sm text-gray-500 mb-6">Apakah Anda yakin ingin menghapus catatan data packing <span
                    class="font-bold text-gray-700"><?= htmlspecialchars($packing['packing_code']) ?></span>? Tindakan ini permanen.</p>

            <form action="packing-edit.php?id=<?= $id ?>" method="POST" class="flex space-x-3">
                <input type="hidden" name="action" value="delete">
                <button type="button" onclick="closeDeleteModal()"
                    class="flex-1 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                    Batal
                </button>
                <!-- Red styled submit delete button -->
                <button type="submit"
                    class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-semibold transition shadow-md">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function openDeleteModal() {
        document.getElementById('deletePackingModal').classList.remove('hidden');
    }
    function closeDeleteModal() {
        document.getElementById('deletePackingModal').classList.add('hidden');
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
