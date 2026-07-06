<?php
header("Location: login.php");
exit;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'operator';

    // Validasi input
    if ($name === '' || $username === '' || $password === '' || $confirm_password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 4) {
        $error = 'Password minimal terdiri dari 4 karakter.';
    } elseif (!in_array($role, ['admin', 'operator', 'supervisor'])) {
        $error = 'Peran (role) tidak valid.';
    } else {
        try {
            $db = Database::connect();
            
            // Cek apakah username sudah ada
            $stmtCheck = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
            $stmtCheck->execute([':username' => $username]);
            
            if ($stmtCheck->fetchColumn() > 0) {
                $error = "Username '$username' sudah terpakai.";
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Simpan user baru
                $stmtInsert = $db->prepare("INSERT INTO users (username, password, name, role) VALUES (:username, :password, :name, :role)");
                $stmtInsert->execute([
                    ':username' => $username,
                    ':password' => $hashedPassword,
                    ':name' => $name,
                    ':role' => $role
                ]);

                // Set flash success message dan arahkan ke login
                Auth::setFlashSuccess("Registrasi berhasil! Silakan masuk menggunakan akun '$username' Anda.");
                header("Location: login.php");
                exit;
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
    <title>Daftar Akun Baru - Persediaan Bahan Penunjang</title>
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
            <div class="inline-flex items-center justify-center p-3 bg-primary-100 text-primary-600 rounded-2xl mb-3">
                <svg class="h-10 w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Daftar Akun Baru</h2>
            <p class="text-slate-500 mt-1">Lengkapi data diri Anda untuk mendaftar</p>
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
        <form action="register.php" method="POST" class="space-y-4">
            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </span>
                    <input type="text" id="name" name="name" required
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                        class="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all sm:text-sm"
                        placeholder="Masukkan nama lengkap Anda">
                </div>
            </div>

            <div>
                <label for="username" class="block text-sm font-medium text-slate-700 mb-1.5">Username (untuk Login)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </span>
                    <input type="text" id="username" name="username" required
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        class="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all sm:text-sm"
                        placeholder="Contoh: budi.s">
                </div>
            </div>

            <div>
                <label for="role" class="block text-sm font-medium text-slate-700 mb-1.5">Peran (Role)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    </span>
                    <select id="role" name="role" required
                        class="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all sm:text-sm">
                        <option value="operator" <?= (($_POST['role'] ?? '') === 'operator') ? 'selected' : '' ?>>Operator Transaksi</option>
                        <option value="supervisor" <?= (($_POST['role'] ?? '') === 'supervisor') ? 'selected' : '' ?>>Supervisor Gudang (Hanya Lihat)</option>
                        <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Administrator</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                            </path>
                        </svg>
                    </span>
                    <input type="password" id="password" name="password" required minlength="4"
                        class="block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:bg-white transition-all sm:text-sm"
                        placeholder="••••••••">
                </div>
            </div>

            <div>
                <label for="confirm_password" class="block text-sm font-medium text-slate-700 mb-1.5">Konfirmasi Password</label>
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
                        placeholder="••••••••">
                </div>
            </div>

            <button type="submit" style="background-color: #4f46e5;"
                class="w-full flex justify-center py-3 px-4 border border-transparent rounded-xl shadow-md text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all">
                Daftar Akun
            </button>
        </form>

        <div class="mt-6 text-center border-t border-slate-100 pt-5 space-y-3">
            <p class="text-sm text-slate-600">
                Sudah memiliki akun? 
                <a href="login.php" class="font-semibold text-primary-600 hover:text-primary-700 transition">
                    Masuk Sekarang &rarr;
                </a>
            </p>
            <p class="text-xs text-slate-400">© 2026 SIP Bahan Penunjang. Hak Cipta Dilindungi.</p>
        </div>
    </div>

</body>

</html>
