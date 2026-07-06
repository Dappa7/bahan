<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireGuest();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower(trim($_POST['username'] ?? ''));
    $name = trim($_POST['name'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validasi input
    if ($username === '' || $name === '' || $new_password === '' || $confirm_password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password baru tidak cocok.';
    } elseif (strlen($new_password) < 4) {
        $error = 'Password baru minimal terdiri dari 4 karakter.';
    } else {
        try {
            $db = Database::connect();
            
            // Cek apakah username dan nama lengkap cocok
            $stmt = $db->prepare("SELECT id FROM users WHERE username = :username AND name = :name LIMIT 1");
            $stmt->execute([
                ':username' => $username,
                ':name' => $name
            ]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Update password baru ke database
                $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
                $stmtUpdate = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
                $stmtUpdate->execute([
                    ':password' => $hashedPassword,
                    ':id' => $user['id']
                ]);

                // Set flash message sukses dan arahkan ke login.php
                Auth::setFlashSuccess("Password berhasil diperbarui! Silakan masuk menggunakan password baru Anda.");
                header("Location: login.php");
                exit;
            } else {
                $error = 'Username atau Nama Lengkap tidak cocok dengan data terdaftar.';
            }
        } catch (\PDOException $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Persediaan Bahan Penunjang</title>
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg">
    <!-- Tailwind CSS -->
    <link rel="stylesheet" href="assets/css/tailwind.css">
    <!-- Google Fonts Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>

<body
    class="bg-gradient-to-tr from-slate-900 via-slate-800 to-primary-950 flex items-center justify-center min-h-screen p-4">

    <div class="w-full max-w-md bg-white/95 backdrop-blur rounded-2xl shadow-2xl border border-white/20 p-8 my-6">
        <!-- Brand/Icon -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center p-3 bg-amber-100 text-amber-600 rounded-2xl mb-3">
                <svg class="h-10 w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 7a2 2 0 012 2m-2-2a2 2 0 00-2 2m2-2a2 2 0 002-2m0 0a2 2 0 00-2-2m2 2h3a3 3 0 003-3V5a3 3 0 00-3-3h-3a3 3 0 00-3 3v3m3 0V4M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Atur Ulang Password</h2>
            <p class="text-slate-500 mt-1">Verifikasi identitas Anda untuk memperbarui password</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-5 p-4 text-sm text-red-700 bg-red-50 rounded-xl border border-red-100 flex items-start space-x-2"
                role="alert">
                <svg class="w-5 h-5 flex-shrink-0 text-red-500 mt-0.5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                    </path>
                </svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <form action="forgot-password.php" method="POST" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-medium text-slate-700 mb-1.5">Username Anda</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </span>
                    <input type="text" id="username" name="username" required
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        class="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all sm:text-sm"
                        placeholder="Contoh: admin">
                </div>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap Terdaftar</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </span>
                    <input type="text" id="name" name="name" required
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                        class="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all sm:text-sm"
                        placeholder="Masukkan nama lengkap Anda">
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4 mt-2">
                <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1.5">Password Baru</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                            </path>
                        </svg>
                    </span>
                    <input type="password" id="new_password" name="new_password" required minlength="4"
                        class="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all sm:text-sm"
                        placeholder="Masukkan password baru">
                </div>
            </div>

            <div>
                <label for="confirm_password" class="block text-sm font-medium text-slate-700 mb-1.5">Konfirmasi Password Baru</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                            </path>
                        </svg>
                    </span>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="4"
                        class="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all sm:text-sm"
                        placeholder="Konfirmasi password baru">
                </div>
            </div>

            <button type="submit" style="background-color: #4f46e5;"
                class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-md text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all">
                Simpan Password Baru
            </button>
        </form>

        <div class="mt-6 text-center border-t border-slate-100 pt-5 space-y-3">
            <p class="text-sm text-slate-600">
                Kembali ke halaman 
                <a href="login.php" class="font-semibold text-primary-600 hover:text-primary-700 transition">
                    Login &rarr;
                </a>
            </p>
            <p class="text-xs text-slate-400">© 2026 SIP Bahan Penunjang. Hak Cipta Dilindungi.</p>
        </div>
    </div>

</body>

</html>
