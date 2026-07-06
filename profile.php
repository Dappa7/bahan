<?php
$pageTitle = 'Profil Pengguna';
$pageHeader = 'Ubah Password & Profil';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
$db = Database::connect();

$userId = Auth::getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        Auth::setFlashError("Semua kolom password wajib diisi.");
    } elseif ($newPassword !== $confirmPassword) {
        Auth::setFlashError("Konfirmasi password baru tidak cocok.");
    } elseif (strlen($newPassword) < 4) {
        Auth::setFlashError("Password baru minimal harus terdiri dari 4 karakter.");
    } else {
        try {
            // Ambil hash password dari database
            $stmt = $db->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $dbHash = $stmt->fetchColumn();

            if ($dbHash && password_verify($currentPassword, $dbHash)) {
                // Hash & simpan password baru
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmtUpdate = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmtUpdate->execute([$newHash, $userId]);
                Auth::setFlashSuccess("Password Anda berhasil diubah.");
            } else {
                Auth::setFlashError("Password saat ini salah.");
            }
        } catch (\PDOException $e) {
            Auth::setFlashError("Terjadi kesalahan sistem: " . $e->getMessage());
        }
    }
    header("Location: profile.php");
    exit;
}

// Ambil data user buat ditampilin
$stmtUser = $db->prepare("SELECT username, name, role, created_at FROM users WHERE id = ? LIMIT 1");
$stmtUser->execute([$userId]);
$userData = $stmtUser->fetch();

include __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-8">

    <!-- User Info Card (1/3 width) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex flex-col items-center text-center">
        <div
            class="h-20 w-20 bg-primary-100 text-primary-600 rounded-full flex items-center justify-center font-bold text-3xl border-2 border-white shadow mb-4">
            <?= strtoupper(substr(Auth::getUsername(), 0, 1)) ?>
        </div>
        <h3 class="text-lg font-bold text-gray-800"><?= htmlspecialchars($userData['name']) ?></h3>
        <p class="text-sm font-mono text-gray-500 mt-0.5">@<?= htmlspecialchars($userData['username']) ?></p>

        <div
            class="mt-4 px-3 py-1 text-xs font-bold uppercase tracking-wider bg-slate-100 text-slate-700 rounded-full border border-slate-200">
            <?= htmlspecialchars($userData['role']) ?>
        </div>

        <div class="w-full border-t border-gray-100 mt-6 pt-4 text-left space-y-2">
            <div>
                <span class="text-xs text-gray-400 block font-medium">Bergabung Sejak</span>
                <span
                    class="text-xs text-gray-600 font-semibold"><?= date('d F Y', strtotime($userData['created_at'])) ?></span>
            </div>
            <div>
                <span class="text-xs text-gray-400 block font-medium">Keamanan Akun</span>
                <span class="text-xs text-green-600 font-semibold flex items-center">
                    <svg class="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M2.166 4.9L8 1.154l5.834 3.746A2 2 0 0115 6.574V13a5 5 0 01-5 5H8a5 5 0 01-5-5V6.574a2 2 0 011.166-1.674zM8 8a1 1 0 011 1v2a1 1 0 11-2 0V9a1 1 0 011-1z"
                            clip-rule="evenodd" />
                    </svg>
                    Terproteksi BCrypt
                </span>
            </div>
        </div>
    </div>

    <!-- Password Change Form Card (2/3 width) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:col-span-2">
        <h3 class="text-md font-bold text-gray-800 mb-6 border-b border-gray-100 pb-3">Ubah Password Keamanan</h3>

        <form action="profile.php" method="POST" class="space-y-4">
            <div>
                <label for="current_password" class="block text-sm font-semibold text-gray-700 mb-1">Password Saat
                    Ini</label>
                <input type="password" id="current_password" name="current_password" required placeholder="••••••••"
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div>
                <label for="new_password" class="block text-sm font-semibold text-gray-700 mb-1">Password Baru</label>
                <input type="password" id="new_password" name="new_password" required placeholder="Minimal 4 karakter"
                    minlength="4"
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div>
                <label for="confirm_password" class="block text-sm font-semibold text-gray-700 mb-1">Konfirmasi Password
                    Baru</label>
                <input type="password" id="confirm_password" name="confirm_password" required
                    placeholder="Ketik ulang password baru..." minlength="4"
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div class="pt-4 flex justify-end border-t border-gray-100">
                <button type="submit"
                    class="py-2.5 px-5 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-bold shadow transition-all">
                    Simpan Password Baru
                </button>
            </div>
        </form>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>