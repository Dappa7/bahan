<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

Auth::requireLogin();

// Connect ke DB dan ambil jumlah low stock item
$db = Database::connect();
$stmtLowStock = $db->query("SELECT COUNT(*) as count FROM items WHERE stock <= min_stock");
$lowStockCount = $stmtLowStock->fetch()['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . " - " : "" ?>Persediaan Bahan Penunjang</title>
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg">
    <!-- Tailwind CSS (Local) -->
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

<body class="bg-gray-50 text-gray-800 flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <!-- Top Navbar -->
        <header class="bg-white border-b border-gray-200 h-16 flex items-center justify-between px-6 z-10">
            <!-- Left Side: Title or Page Header -->
            <div class="flex items-center space-x-3">
                <button id="sidebar-toggle" class="md:hidden text-gray-500 hover:text-gray-700 focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <h1 class="text-xl font-semibold text-gray-800 hidden md:block">
                    <?= isset($pageHeader) ? htmlspecialchars($pageHeader) : "Bahan Penolong" ?>
                </h1>
            </div>

            <!-- Right Side: User profile & Alerts -->
            <div class="flex items-center space-x-4">
                <!-- Low Stock Notification Badge -->
                <div class="relative">
                    <?php if ($lowStockCount > 0): ?>
                        <a href="barang.php?filter=low_stock"
                            class="relative p-2 text-red-500 hover:text-red-600 rounded-full hover:bg-red-50 transition-colors flex items-center justify-center"
                            title="Stok menipis!">
                            <svg class="w-6 h-6 animate-swing origin-top" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                                </path>
                            </svg>
                            <span
                                class="absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-red-100 transform translate-x-1/3 -translate-y-1/3 bg-red-600 rounded-full">
                                <?= $lowStockCount ?>
                            </span>
                        </a>
                    <?php else: ?>
                        <div class="p-2 text-gray-400 rounded-full flex items-center justify-center" title="Stok Aman">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                                </path>
                            </svg>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Vertical Divider -->
                <div class="h-6 w-px bg-gray-200"></div>

                <!-- User Info Profile Dropdown -->
                <div class="flex items-center space-x-3">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-gray-700"><?= htmlspecialchars(Auth::getName()) ?></p>
                        <p class="text-xs text-gray-500 uppercase tracking-wider font-medium">
                            <?= htmlspecialchars(Auth::getRole()) ?>
                        </p>
                    </div>
                    <a href="profile.php"
                        class="h-9 w-9 rounded-full bg-primary-600 text-white flex items-center justify-center font-bold text-lg border-2 border-white shadow hover:bg-primary-700 transition"
                        title="Profil & Ubah Password">
                        <?= strtoupper(substr(Auth::getUsername(), 0, 1)) ?>
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Inner Content dengan Scroll -->
        <main class="flex-1 overflow-y-auto p-6 bg-slate-50">
            <?= Auth::renderFlashAlerts() ?>

            <!-- Warning Banner jika Stok Low -->
            <?php if ($lowStockCount > 0 && !isset($hideGlobalWarning)): ?>
                <div
                    class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 text-red-500 mr-3">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm text-red-700 font-semibold">
                                Peringatan! Ada <?= $lowStockCount ?> barang penunjang yang stoknya berada di bawah batas
                                minimum.
                            </p>
                        </div>
                    </div>
                    <div class="ml-4">
                        <a href="barang.php?filter=low_stock"
                            class="text-sm font-semibold text-red-700 hover:text-red-900 underline">
                            Lihat Barang &rarr;
                        </a>
                    </div>
                </div>
            <?php endif; ?>