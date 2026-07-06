<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = Auth::getRole();
?>
<!-- Sidebar Component -->
<aside id="sidebar" class="bg-slate-900 text-slate-300 w-64 flex-shrink-0 flex flex-col justify-between absolute md:relative z-20 h-full transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out border-r border-slate-800">
    <div>
        <!-- Brand Logo Header -->
        <div class="h-16 flex items-center justify-between px-6 bg-slate-950 border-b border-slate-800">
            <a href="index.php" class="flex items-center space-x-2">
                <!-- Box Logo SVG -->
                <svg class="h-8 w-8 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
                <span class="text-white font-bold text-lg tracking-wider">SIP - BAHAN</span>
            </a>
            <!-- Mobile Close Button -->
            <button id="sidebar-close" class="md:hidden text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="mt-6 px-4 space-y-1">
            <!-- Dashboard (All) -->
            <a href="index.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors group <?= $current_page == 'index.php' ? 'bg-primary-600 text-white font-medium' : 'hover:bg-slate-800 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"></path>
                </svg>
                <span>Dashboard</span>
            </a>

            <!-- Barang / Stok (All) -->
            <a href="barang.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors group <?= ($current_page == 'barang.php' || $current_page == 'barang-detail.php') ? 'bg-primary-600 text-white font-medium' : 'hover:bg-slate-800 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
                <span>Persediaan Barang</span>
            </a>

            <!-- Transaksi (Admin, Operator) -->
            <?php if ($role === 'admin' || $role === 'operator'): ?>
                <a href="transaksi.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors group <?= ($current_page == 'transaksi.php' || $current_page == 'transaksi-edit.php') ? 'bg-primary-600 text-white font-medium' : 'hover:bg-slate-800 hover:text-white' ?>">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                    </svg>
                    <span>Transaksi Barang</span>
                </a>
            <?php endif; ?>

            <!-- Data Packing (All) -->
            <a href="packing.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors group <?= ($current_page == 'packing.php' || $current_page == 'packing-edit.php') ? 'bg-primary-600 text-white font-medium' : 'hover:bg-slate-800 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path>
                </svg>
                <span>Data Packing</span>
            </a>

            <!-- Laporan (All) -->
            <a href="laporan.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors group <?= $current_page == 'laporan.php' ? 'bg-primary-600 text-white font-medium' : 'hover:bg-slate-800 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H3a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>Laporan Transaksi</span>
            </a>

            <!-- Kelola User (Admin only) -->
            <?php if ($role === 'admin'): ?>
                <a href="users.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors group <?= $current_page == 'users.php' ? 'bg-primary-600 text-white font-medium' : 'hover:bg-slate-800 hover:text-white' ?>">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    <span>Kelola Pengguna</span>
                </a>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Bottom Actions -->
    <div class="p-4 border-t border-slate-800 space-y-1">
        <a href="profile.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors hover:bg-slate-800 hover:text-white <?= $current_page == 'profile.php' ? 'text-white bg-slate-800' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
            <span>Pengaturan</span>
        </a>
        <a href="logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors hover:bg-red-950 hover:text-red-300 text-red-400">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
            </svg>
            <span>Keluar</span>
        </a>
    </div>
</aside>

<!-- Sidebar Overlay for Mobile -->
<div id="sidebar-overlay" class="fixed inset-0 bg-slate-900 bg-opacity-50 z-19 hidden md:hidden transition-opacity"></div>
