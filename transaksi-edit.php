<?php
$pageTitle = 'Ubah Transaksi';
$pageHeader = 'Edit Log Transaksi';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireRole('admin');
$db = Database::connect();

$id = (int) ($_GET['id'] ?? 0);

// Ambil data transaksi
$stmtTrx = $db->prepare("
    SELECT t.*, i.name as item_name, i.stock as item_stock, i.unit as item_unit 
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    WHERE t.id = ? LIMIT 1
");
$stmtTrx->execute([$id]);
$transaction = $stmtTrx->fetch();

if (!$transaction) {
    Auth::setFlashError("Transaksi tidak ditemukan.");
    header("Location: transaksi.php");
    exit;
}

// Proses form Update/Hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. AKSI HAPUS
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        try {
            $db->beginTransaction();

            // Ambil ulang stok barang saat ini
            $stmtItem = $db->prepare("SELECT stock, name FROM items WHERE id = ? FOR UPDATE");
            $stmtItem->execute([$transaction['item_id']]);
            $item = $stmtItem->fetch();

            // Balikin efek transaksi ke stok
            if ($transaction['type'] === 'in') {
                // Tadi nambah stok, jadi hapusnya harus kurangin
                if ($item['stock'] < $transaction['quantity']) {
                    throw new Exception("Transaksi tidak dapat dihapus karena akan mengakibatkan stok '" . $item['name'] . "' menjadi negatif.");
                }
                $stmtUpdate = $db->prepare("UPDATE items SET stock = stock - ? WHERE id = ?");
            } else {
                // Tadi ngurangin stok, jadi hapusnya harus nambahin balik
                $stmtUpdate = $db->prepare("UPDATE items SET stock = stock + ? WHERE id = ?");
            }
            $stmtUpdate->execute([$transaction['quantity'], $transaction['item_id']]);

            // Hapus record transaksi
            $stmtDel = $db->prepare("DELETE FROM transactions WHERE id = ?");
            $stmtDel->execute([$id]);

            $db->commit();
            Auth::setFlashSuccess("Transaksi " . $transaction['transaction_code'] . " berhasil dihapus.");
            header("Location: transaksi.php");
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            Auth::setFlashError("Gagal menghapus transaksi: " . $e->getMessage());
            header("Location: transaksi-edit.php?id=" . $id);
            exit;
        }
    }

    // 2. AKSI UPDATE
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        $quantity = (int) ($_POST['quantity'] ?? 0);
        $type = trim($_POST['type'] ?? '');
        $transaction_date = trim($_POST['transaction_date'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($quantity <= 0 || $type === '' || $transaction_date === '') {
            Auth::setFlashError("Jumlah, jenis, dan tanggal transaksi wajib diisi.");
        } else {
            try {
                $db->beginTransaction();

                // Ambil data barang & kunci biar nggak bentrok
                $stmtItem = $db->prepare("SELECT stock, name, unit FROM items WHERE id = ? FOR UPDATE");
                $stmtItem->execute([$transaction['item_id']]);
                $item = $stmtItem->fetch();

                // Langkah 1: Balikin dulu efek transaksi lama ke stok
                $revertedStock = $item['stock'];
                if ($transaction['type'] === 'in') {
                    $revertedStock -= $transaction['quantity'];
                } else {
                    $revertedStock += $transaction['quantity'];
                }

                if ($revertedStock < 0) {
                    throw new Exception("Kegagalan perhitungan stok: Reversal transaksi mengakibatkan stok minus.");
                }

                // Langkah 2: Validasi parameter transaksi baru terhadap stok yang udah di-revert
                if (($type === 'out_usage' || $type === 'out_damaged') && $quantity > $revertedStock) {
                    throw new Exception("Stok tidak mencukupi. Dengan perubahan ini, stok '" . $item['name'] . "' tersisa " . $revertedStock . " " . $item['unit'] . ", namun Anda meminta keluar sebesar " . $quantity . ".");
                }

                // Langkah 3: Terapkan efek transaksi baru ke stok
                $finalStock = $revertedStock;
                if ($type === 'in') {
                    $finalStock += $quantity;
                } else {
                    $finalStock -= $quantity;
                }

                // Langkah 4: Update ke database
                $stmtUpdate = $db->prepare("UPDATE items SET stock = ? WHERE id = ?");
                $stmtUpdate->execute([$finalStock, $transaction['item_id']]);

                $stmtUpdateTrx = $db->prepare("
                    UPDATE transactions 
                    SET type = ?, quantity = ?, transaction_date = ?, description = ? 
                    WHERE id = ?
                ");
                $stmtUpdateTrx->execute([$type, $quantity, $transaction_date, $description, $id]);

                $db->commit();
                Auth::setFlashSuccess("Transaksi " . $transaction['transaction_code'] . " berhasil diperbarui.");
                header("Location: transaksi.php");
                exit;
            } catch (Exception $e) {
                $db->rollBack();
                Auth::setFlashError($e->getMessage());
            }
        }
        header("Location: transaksi-edit.php?id=" . $id);
        exit;
    }
}

// Ambil daftar barang (walau kita freeze perubahan item biar audit tetap aman)
include __DIR__ . '/includes/header.php';
?>

<!-- Back Link -->
<div class="mb-6">
    <a href="transaksi.php"
        class="inline-flex items-center text-sm font-semibold text-primary-600 hover:text-primary-800 transition">
        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18">
            </path>
        </svg>
        Kembali ke Daftar Transaksi
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Edit Form Card (2/3 width) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 lg:col-span-2">
        <h3 class="text-lg font-bold text-gray-800 mb-6 border-b border-gray-100 pb-3">Form Ubah Transaksi:
            <?= htmlspecialchars($transaction['transaction_code']) ?>
        </h3>

        <form action="transaksi-edit.php?id=<?= $id ?>" method="POST" class="space-y-5">
            <input type="hidden" name="action" value="update">

            <!-- Item Display (Frozen) -->
            <div>
                <label class="block text-sm font-semibold text-gray-500 mb-1">Barang Penolong</label>
                <input type="text"
                    value="<?= htmlspecialchars($transaction['item_name']) ?> (Kode: <?= htmlspecialchars($transaction['item_code']) ?>)"
                    disabled
                    class="w-full px-3 py-2 bg-gray-100 text-gray-500 border border-gray-200 rounded-xl text-sm cursor-not-allowed">
            </div>

            <!-- Transaction Type selection -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Jenis Transaksi</label>
                <div class="grid grid-cols-3 gap-3">
                    <label
                        class="border border-gray-200 rounded-xl p-3 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-slate-50 transition">
                        <input type="radio" name="type" value="in" required <?= $transaction['type'] === 'in' ? 'checked' : '' ?> class="accent-primary-600 mb-1">
                        <span class="text-xs font-semibold text-green-700">Penerimaan (+)</span>
                    </label>
                    <label
                        class="border border-gray-200 rounded-xl p-3 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-slate-50 transition">
                        <input type="radio" name="type" value="out_usage" <?= $transaction['type'] === 'out_usage' ? 'checked' : '' ?> class="accent-primary-600 mb-1">
                        <span class="text-xs font-semibold text-blue-700">Pemakaian (-)</span>
                    </label>
                    <label
                        class="border border-gray-200 rounded-xl p-3 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-slate-50 transition">
                        <input type="radio" name="type" value="out_damaged" <?= $transaction['type'] === 'out_damaged' ? 'checked' : '' ?> class="accent-primary-600 mb-1">
                        <span class="text-xs font-semibold text-amber-700">Barang Rusak (-)</span>
                    </label>
                </div>
            </div>

            <!-- Quantity and Unit display -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Jumlah (Quantity)</label>
                <div class="relative rounded-xl">
                    <input type="number" name="quantity" min="1" value="<?= $transaction['quantity'] ?>" required
                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                        <span class="text-gray-400 text-sm"><?= htmlspecialchars($transaction['item_unit']) ?></span>
                    </div>
                </div>
            </div>

            <!-- Transaction Date -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Transaksi</label>
                <input type="date" name="transaction_date" value="<?= $transaction['transaction_date'] ?>" required
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <!-- Description -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Keterangan / Memo</label>
                <textarea name="description" rows="3"
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"><?= htmlspecialchars($transaction['description']) ?></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-gray-100">
                <a href="transaksi.php"
                    class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                    Batal
                </a>
                <button type="submit"
                    class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold transition shadow-md">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    <!-- Danger Deletion Zone Card (1/3 width) -->
    <div class="space-y-6">
        <!-- Stock Balance Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-3">Informasi Stok</h4>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Stok Gudang Saat Ini:</span>
                    <span class="text-sm font-bold text-gray-800"><?= number_format($transaction['item_stock']) ?>
                        <?= htmlspecialchars($transaction['item_unit']) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Jumlah Transaksi Ini:</span>
                    <span class="text-sm font-bold text-gray-800"><?= number_format($transaction['quantity']) ?>
                        <?= htmlspecialchars($transaction['item_unit']) ?></span>
                </div>
            </div>
        </div>

        <!-- Delete Box -->
        <div class="bg-white rounded-2xl shadow-sm border border-red-100 p-6">
            <h4 class="text-sm font-bold text-red-700 mb-2">Zona Bahaya</h4>
            <p class="text-xs text-gray-500 mb-4">Menghapus transaksi ini akan mengembalikan stok barang ke keadaan
                semula. Pastikan stok mencukupi untuk penyesuaian ini.</p>

            <button onclick="openDeleteModal()"
                class="w-full py-2.5 px-4 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-xl text-sm font-semibold transition">
                Hapus Transaksi Ini
            </button>
        </div>
    </div>
</div>

<!-- DELETE CONFIRMATION MODAL -->
<div id="deleteTrxModal"
    class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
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
            <h3 class="text-lg font-bold text-gray-800 mb-2">Hapus Transaksi?</h3>
            <p class="text-sm text-gray-500 mb-6">Apakah Anda yakin ingin menghapus catatan transaksi <span
                    class="font-bold text-gray-700"><?= htmlspecialchars($transaction['transaction_code']) ?></span>?
                Stok barang akan disesuaikan kembali.</p>

            <form action="transaksi-edit.php?id=<?= $id ?>" method="POST" class="flex space-x-3">
                <input type="hidden" name="action" value="delete">
                <button type="button" onclick="closeDeleteModal()"
                    class="flex-1 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                    Batal
                </button>
                <button type="submit"
                    class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-green-700 rounded-xl text-sm font-semibold transition shadow-md">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function openDeleteModal() {
        document.getElementById('deleteTrxModal').classList.remove('hidden');
    }
    function closeDeleteModal() {
        document.getElementById('deleteTrxModal').classList.add('hidden');
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>