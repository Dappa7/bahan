<?php
$pageTitle = 'Kelola Pengguna';
$pageHeader = 'Kelola Pengguna Sistem';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireRole('admin');
$db = Database::connect();

// Proses form submit (Tambah, Edit, Hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. BUAT USER BARU
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $username = strtolower(trim($_POST['username'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $roleInput = trim($_POST['role'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $name === '' || $roleInput === '' || $password === '') {
            Auth::setFlashError("Semua input wajib diisi.");
        } else {
            try {
                // Cek apakah username-nya udah kepake
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                $stmtCheck->execute([$username]);
                if ($stmtCheck->fetchColumn() > 0) {
                    Auth::setFlashError("Username '$username' sudah terpakai.");
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("INSERT INTO users (username, password, name, role) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$username, $hashedPassword, $name, $roleInput]);
                    Auth::setFlashSuccess("Pengguna '$name' berhasil ditambahkan.");
                }
            } catch (\PDOException $e) {
                Auth::setFlashError("Gagal menambahkan pengguna: " . $e->getMessage());
            }
        }
        header("Location: users.php");
        exit;
    }

    // 2. UPDATE USER
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        $id = (int) $_POST['id'];
        $username = strtolower(trim($_POST['username'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $roleInput = trim($_POST['role'] ?? '');
        $password = $_POST['password'] ?? ''; // Update password opsional

        if ($username === '' || $name === '' || $roleInput === '') {
            Auth::setFlashError("Username, Nama, dan Peran wajib diisi.");
        } else {
            try {
                // Cek username duplikat (kecuali user yang lagi diedit)
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
                $stmtCheck->execute([$username, $id]);
                if ($stmtCheck->fetchColumn() > 0) {
                    Auth::setFlashError("Username '$username' sudah digunakan oleh pengguna lain.");
                } else {
                    if ($password !== '') {
                        // Update sekalian ganti password
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, name = ?, role = ? WHERE id = ?");
                        $stmt->execute([$username, $hashedPassword, $name, $roleInput, $id]);
                    } else {
                        // Update tanpa ganti password
                        $stmt = $db->prepare("UPDATE users SET username = ?, name = ?, role = ? WHERE id = ?");
                        $stmt->execute([$username, $name, $roleInput, $id]);
                    }

                    // Kalau ngedit diri sendiri, update juga data di session
                    if ($id === (int) Auth::getUserId()) {
                        $_SESSION['user_username'] = $username;
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_role'] = $roleInput;
                    }

                    Auth::setFlashSuccess("Detail pengguna berhasil diperbarui.");
                }
            } catch (\PDOException $e) {
                Auth::setFlashError("Gagal memperbarui pengguna: " . $e->getMessage());
            }
        }
        header("Location: users.php");
        exit;
    }

    // 3. HAPUS USER
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = (int) $_POST['id'];

        if ($id === (int) Auth::getUserId()) {
            Auth::setFlashError("Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.");
        } else {
            try {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                Auth::setFlashSuccess("Pengguna berhasil dihapus.");
            } catch (\PDOException $e) {
                Auth::setFlashError("Gagal menghapus pengguna: " . $e->getMessage());
            }
        }
        header("Location: users.php");
        exit;
    }
}

// Ambil semua data user
$users = $db->query("SELECT id, username, name, role, created_at FROM users ORDER BY name ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Header Action Button -->
<div class="mb-6 flex justify-end">
    <button onclick="openCreateModal()"
        class="flex items-center justify-center space-x-2 py-2.5 px-4 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold shadow transition-all">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
        </svg>
        <span>Tambah Pengguna Baru</span>
    </button>
</div>

<!-- Users list table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col"
                        class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama
                        Lengkap</th>
                    <th scope="col"
                        class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Username</th>
                    <th scope="col"
                        class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Peran
                        (Role)</th>
                    <th scope="col"
                        class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tanggal
                        Dibuat</th>
                    <th scope="col"
                        class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-36">
                        Aksi</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-100">
                <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div
                                        class="h-9 w-9 rounded-full bg-slate-100 text-slate-800 flex items-center justify-center font-bold text-md border border-slate-200 mr-3">
                                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                    </div>
                                    <div class="text-sm font-semibold text-gray-800">
                                        <?= htmlspecialchars($user['name']) ?>
                                        <?php if ($user['id'] === (int) Auth::getUserId()): ?>
                                                <span
                                                    class="ml-1 px-2 py-0.5 text-[10px] font-bold bg-primary-100 text-primary-700 rounded-full">Saya</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 font-mono">
                                <?= htmlspecialchars($user['username']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <?php if ($user['role'] === 'admin'): ?>
                                        <span
                                            class="px-2.5 py-1 text-xs font-semibold bg-red-50 text-red-700 rounded-full border border-red-100">Administrator</span>
                                <?php elseif ($user['role'] === 'operator'): ?>
                                        <span
                                            class="px-2.5 py-1 text-xs font-semibold bg-blue-50 text-blue-700 rounded-full border border-blue-100">Operator</span>
                                <?php else: ?>
                                        <span
                                            class="px-2.5 py-1 text-xs font-semibold bg-purple-50 text-purple-700 rounded-full border border-purple-100">Supervisor</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= date('d M Y H:i', strtotime($user['created_at'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                <div class="flex items-center justify-center space-x-2">
                                    <!-- Edit Button -->
                                    <button onclick='openEditModal(<?= json_encode($user) ?>)'
                                        class="p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition" title="Edit Akun">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z">
                                            </path>
                                        </svg>
                                    </button>

                                    <!-- Delete Button -->
                                    <?php if ($user['id'] !== (int) Auth::getUserId()): ?>
                                            <button
                                                onclick="openDeleteModal(<?= $user['id'] ?>, '<?= htmlspecialchars($user['name'], ENT_QUOTES) ?>')"
                                                class="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus Akun">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                    </path>
                                                </svg>
                                            </button>
                                    <?php else: ?>
                                            <span class="p-1.5 text-gray-300 cursor-not-allowed">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                    </path>
                                                </svg>
                                            </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODALS -->

<!-- 1. TAMBAH USER MODAL -->
<div id="createUserModal"
    class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
    <div
        class="bg-white rounded-2xl shadow-xl w-full max-w-md border border-gray-100 overflow-hidden transform transition-all">
        <div class="px-6 py-4 bg-slate-50 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 text-lg">Tambah Pengguna Baru</h3>
            <button onclick="closeCreateModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                    </path>
                </svg>
            </button>
        </div>
        <form action="users.php" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="create">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" name="name" required placeholder="Contoh: Budi Santoso"
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username (untuk Login)</label>
                <input type="text" name="username" required placeholder="Contoh: budi.s"
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Peran (Role)</label>
                <select name="role" required
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="">-- Pilih Peran --</option>
                    <option value="admin">Administrator</option>
                    <option value="operator">Operator Transaksi</option>
                    <option value="supervisor">Supervisor Gudang (Hanya Lihat)</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="password" required placeholder="••••••••" minlength="4"
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-gray-100">
                <button type="button" onclick="closeCreateModal()"
                    class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold transition shadow-md">
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT USER MODAL -->
<div id="editUserModal"
    class="fixed inset-0 bg-slate-900 bg-opacity-50 z-50 flex items-center justify-center p-4 hidden">
    <div
        class="bg-white rounded-2xl shadow-xl w-full max-w-md border border-gray-100 overflow-hidden transform transition-all">
        <div class="px-6 py-4 bg-slate-50 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800 text-lg">Edit Detail Pengguna</h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                    </path>
                </svg>
            </button>
        </div>
        <form action="users.php" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="update">
            <input type="hidden" id="edit_id" name="id">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" id="edit_name" name="name" required
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username (untuk Login)</label>
                <input type="text" id="edit_username" name="username" required
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Peran (Role)</label>
                <select id="edit_role" name="role" required
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="admin">Administrator</option>
                    <option value="operator">Operator Transaksi</option>
                    <option value="supervisor">Supervisor Gudang (Hanya Lihat)</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru (Biarkan kosong jika tidak
                    diganti)</label>
                <input type="password" name="password" placeholder="••••••••" minlength="4"
                    class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>

            <div class="pt-4 flex justify-end space-x-3 border-t border-gray-100">
                <button type="button" onclick="closeEditModal()"
                    class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-green-700 rounded-xl text-sm font-semibold transition shadow-md">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. HAPUS USER CONFIRMATION MODAL -->
<div id="deleteUserModal"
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
            <h3 class="text-lg font-bold text-gray-800 mb-2">Hapus Pengguna?</h3>
            <p class="text-sm text-gray-500 mb-6">Apakah Anda yakin ingin menghapus akun pengguna <span
                    id="delete_username_label" class="font-bold text-gray-700"></span>? Hak akses mereka ke sistem akan
                segera dicabut.</p>

            <form action="users.php" method="POST" class="flex space-x-3">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="delete_id" name="id">
                <button type="button" onclick="closeDeleteModal()"
                    class="flex-1 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-sm font-semibold transition">
                    Batal
                </button>
                <button type="submit"
                    class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-green-700 rounded-xl text-sm font-semibold transition shadow-md">
                    Hapus Akun
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function openCreateModal() {
        document.getElementById('createUserModal').classList.remove('hidden');
    }
    function closeCreateModal() {
        document.getElementById('createUserModal').classList.add('hidden');
    }

    function openEditModal(user) {
        document.getElementById('edit_id').value = user.id;
        document.getElementById('edit_name').value = user.name;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_role').value = user.role;
        document.getElementById('editUserModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editUserModal').classList.add('hidden');
    }

    function openDeleteModal(id, name) {
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_username_label').innerText = name;
        document.getElementById('deleteUserModal').classList.remove('hidden');
    }
    function closeDeleteModal() {
        document.getElementById('deleteUserModal').classList.add('hidden');
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>