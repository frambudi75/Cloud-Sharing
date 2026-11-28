<?php
$pageTitle = 'Analisis Kapasitas Penyimpanan Server - File Sharing Cloud';
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Services\StorageService;

$totalServerBytes = max(1, (int)($driverBreakdown['total_bytes'] ?? 0));
?>

<div class="min-h-full relative flex flex-col bg-slate-50 dark:bg-slate-950 overflow-x-hidden" id="serverStorageApp" data-csrf="<?= htmlspecialchars($csrfToken) ?>">

    <!-- Subtle Ambient Background Grid -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#cbd5e1_1px,transparent_1px),linear-gradient(to_bottom,#cbd5e1_1px,transparent_1px)] dark:bg-[linear-gradient(to_right,#1e293b_1px,transparent_1px),linear-gradient(to_bottom,#1e293b_1px,transparent_1px)] bg-[size:3rem_3rem] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_30%,#000_60%,transparent_100%)] opacity-35 pointer-events-none"></div>

    <!-- Top Navigation Bar -->
    <header class="relative z-30 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 sticky top-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="?action=drive" class="flex items-center space-x-2.5 group">
                    <img src="assets/img/favicon.svg" alt="Cloud Sharing Logo" 
                         class="h-9 w-9 rounded-lg shadow-sm group-hover:scale-105 transition-all duration-200">
                    <span class="font-bold text-slate-900 dark:text-white text-lg tracking-tight">Cloud Sharing</span>
                </a>
                <span class="text-slate-300 dark:text-slate-700">/</span>
                <span class="font-semibold text-slate-700 dark:text-slate-300 text-sm flex items-center">
                    Kapasitas Server
                    <span class="ml-2 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 dark:bg-indigo-950/80 text-indigo-700 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 uppercase tracking-wider">Khusus Admin</span>
                </span>
            </div>

            <!-- Header Navigation Buttons -->
            <div class="flex items-center space-x-2 sm:space-x-3">
                <!-- Dark Mode Toggle Button -->
                <button type="button" id="themeToggleBtn" onclick="toggleDarkMode()" 
                        class="h-9 w-9 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 transition-colors" 
                        title="Ganti Mode Terang / Gelap">
                    <svg id="themeIconSun" class="w-4 h-4 hidden text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <svg id="themeIconMoon" class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                </button>

                <a href="?action=server" 
                   class="inline-flex items-center h-9 px-3 sm:px-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold shadow-xs transition-colors">
                    <svg class="w-4 h-4 sm:mr-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path>
                    </svg>
                    <span class="hidden sm:inline">Pengaturan Server</span>
                </a>

                <a href="?action=users" 
                   class="inline-flex items-center h-9 px-3 sm:px-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold shadow-xs transition-colors">
                    <svg class="w-4 h-4 sm:mr-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    <span class="hidden sm:inline">Kelola Pengguna</span>
                </a>

                <a href="?action=drive" 
                   class="inline-flex items-center h-9 px-3 sm:px-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold shadow-xs transition-colors">
                    <svg class="w-4 h-4 sm:mr-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                    </svg>
                    <span class="hidden sm:inline">Buka Drive Saya</span>
                </a>

                <a href="?action=logout" class="inline-flex items-center justify-center h-9 px-3 text-xs font-semibold rounded-xl text-slate-700 dark:text-slate-300 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/50 border border-slate-200 dark:border-slate-800 hover:border-red-200 transition-colors">
                    Keluar
                </a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center">
                    Analisis Kapasitas & Penyimpanan Server
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Pantau distribusi kapasitas ruang disk server, alokasi Object Storage S3, kategori seluruh berkas, serta berkas terbesar dari semua pengguna.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="?action=server_storage" class="inline-flex items-center h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold transition-all shadow-2xs">
                    🔄 Segarkan Data
                </a>
            </div>
        </div>

        <!-- Section 1: KPI Top Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- Card 1: Partisi Disk Server Fisik -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Partisi Disk Server</span>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400">Fisik</span>
                    </div>
                    <div class="text-xl font-bold text-slate-900 dark:text-white">
                        <?= StorageService::formatBytes($diskUsed) ?>
                        <span class="text-xs font-normal text-slate-400">/ <?= StorageService::formatBytes($diskTotal) ?></span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Sisa bebas: <strong class="text-emerald-600 dark:text-emerald-400"><?= StorageService::formatBytes($diskFree) ?></strong> (<?= $diskPercent ?>% terpakai)
                    </p>
                </div>
                <div class="mt-4">
                    <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-500 <?= $diskPercent > 90 ? 'bg-red-500' : ($diskPercent > 75 ? 'bg-amber-500' : 'bg-brand-600') ?>" 
                             style="width: <?= min(100, max(2, $diskPercent)) ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Cloudra S3 Object Storage -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Object Storage S3</span>
                        <?php if ($driver === 's3'): ?>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400">Driver Aktif</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500">Standby</span>
                        <?php endif; ?>
                    </div>
                    <div class="text-xl font-bold text-slate-900 dark:text-white">
                        <?= StorageService::formatBytes($driverBreakdown['s3_bytes']) ?>
                        <span class="text-xs font-normal text-slate-400">/ 100 GB</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Bucket: <code class="font-mono text-slate-800 dark:text-slate-200 font-bold"><?= htmlspecialchars($s3Bucket) ?></code> (<?= number_format($driverBreakdown['s3_count']) ?> objek)
                    </p>
                </div>
                <div class="mt-4">
                    <?php 
                        $s3QuotaBytes = 100 * 1024 * 1024 * 1024;
                        $s3Percent = round(($driverBreakdown['s3_bytes'] / $s3QuotaBytes) * 100, 1);
                    ?>
                    <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden">
                        <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 transition-all duration-500" 
                             style="width: <?= min(100, max(2, $s3Percent)) ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Card 3: Total Berkas Seluruh Server -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Berkas Server</span>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400">Aktif</span>
                    </div>
                    <div class="text-xl font-bold text-slate-900 dark:text-white">
                        <?= number_format($driverBreakdown['total_files']) ?> <span class="text-xs font-normal text-slate-400">berkas</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Akumulasi: <strong class="text-slate-800 dark:text-slate-200"><?= StorageService::formatBytes($driverBreakdown['total_bytes']) ?></strong>
                    </p>
                </div>
                <div class="mt-4 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                    <span>Lokal: <?= number_format($driverBreakdown['local_count']) ?></span>
                    <span>S3: <?= number_format($driverBreakdown['s3_count']) ?></span>
                </div>
            </div>

            <!-- Card 4: Total Alokasi Kuota Pengguna -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Alokasi Kuota User</span>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400"><?= $totalUsers ?> User</span>
                    </div>
                    <div class="text-xl font-bold text-slate-900 dark:text-white">
                        <?= StorageService::formatBytes($totalUserStorage) ?>
                        <span class="text-xs font-normal text-slate-400">/ <?= StorageService::formatBytes($totalAllocatedQuota) ?></span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Pemakaian kuota akun: <strong><?= $totalAllocatedQuota > 0 ? round(($totalUserStorage / $totalAllocatedQuota) * 100, 1) : 0 ?>%</strong>
                    </p>
                </div>
                <div class="mt-4">
                    <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden">
                        <div class="h-full rounded-full bg-blue-500 transition-all duration-500" 
                             style="width: <?= min(100, max(2, $totalAllocatedQuota > 0 ? round(($totalUserStorage / $totalAllocatedQuota) * 100, 1) : 0)) ?>%"></div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Section 2: Server-wide Category Breakdown Overview Card (Identik dengan Screenshot User) -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center">
                        Rincian Penggunaan Kapasitas Penyimpanan Seluruh Server
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Analisis distribusi kapasitas ruang penyimpanan seluruh pengguna berdasarkan kategori tipe berkas.</p>
                </div>
                <div class="text-left sm:text-right font-mono">
                    <span class="text-base font-extrabold text-brand-600 dark:text-brand-400"><?= StorageService::formatBytes($driverBreakdown['total_bytes']) ?></span>
                    <span class="text-xs text-slate-400"> (<?= number_format($driverBreakdown['total_files']) ?> berkas aktif)</span>
                </div>
            </div>

            <!-- Large Segmented Bar (Warna-warni sesuai kategori) -->
            <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-4 overflow-hidden flex p-0.5 gap-0.5 border border-slate-200/60 dark:border-slate-700/60">
                <?php if ($totalServerBytes > 0 && !empty($categoryBreakdown)): ?>
                    <?php foreach ($categoryBreakdown as $cat): ?>
                        <?php if ($cat['size'] > 0): ?>
                            <?php $segPercent = ($cat['size'] / $totalServerBytes) * 100; ?>
                            <div class="h-full first:rounded-l-full last:rounded-r-full transition-all duration-500"
                                 style="width: <?= max(1.5, $segPercent) ?>%; background-color: <?= $cat['color'] ?>;"
                                 title="<?= $cat['label'] ?>: <?= StorageService::formatBytes($cat['size']) ?> (<?= $cat['count'] ?> berkas)"></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="bg-brand-500 h-full rounded-full w-full"></div>
                <?php endif; ?>
            </div>

            <!-- Category Breakdown Cards Grid (6 Kategori) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 pt-2">
                <?php foreach ($categoryBreakdown as $key => $cat): ?>
                    <?php 
                        $catPercent = $totalServerBytes > 0 ? round(($cat['size'] / $totalServerBytes) * 100, 1) : 0;
                    ?>
                    <div class="p-3.5 rounded-xl border border-slate-200/70 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="inline-flex items-center text-xs font-bold text-slate-800 dark:text-slate-200">
                                    <span class="w-2.5 h-2.5 rounded-full mr-1.5 shrink-0" style="background-color: <?= $cat['color'] ?>"></span>
                                    <?= htmlspecialchars($cat['label']) ?>
                                </span>
                                <span class="text-[10px] font-mono text-slate-400"><?= $catPercent ?>%</span>
                            </div>
                            <div class="font-mono text-xs sm:text-sm font-bold text-slate-900 dark:text-white"><?= StorageService::formatBytes((int)$cat['size']) ?></div>
                        </div>
                        <div class="text-[10px] text-slate-400 mt-2 font-medium"><?= number_format((int)$cat['count']) ?> berkas</div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Section 3: Driver Comparison & Top 10 Consumers Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left (1 Col): Distribusi Driver Storage (Lokal vs S3) -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-xs flex flex-col justify-between space-y-5">
                <div>
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">
                                🗄️
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Distribusi Driver Fisik</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Lokasi penyimpanan berkas saat ini.</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-4">
                        <!-- Driver 1: S3 Object Storage -->
                        <div class="p-3.5 rounded-xl border border-amber-200/70 dark:border-amber-900/40 bg-amber-50/50 dark:bg-amber-950/20 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-amber-900 dark:text-amber-300 flex items-center">
                                    ☁️ Cloudra S3 Object Storage
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $driver === 's3' ? 'bg-amber-200 text-amber-900 dark:bg-amber-800 dark:text-amber-100' : 'bg-slate-200 text-slate-700' ?>">
                                    <?= $driver === 's3' ? 'Driver Default' : 'Terkoneksi' ?>
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600 dark:text-slate-400">Total Objek:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white"><?= number_format($driverBreakdown['s3_count']) ?> berkas</span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600 dark:text-slate-400">Ukuran Terpakai:</span>
                                <span class="font-mono font-bold text-amber-700 dark:text-amber-400"><?= StorageService::formatBytes($driverBreakdown['s3_bytes']) ?></span>
                            </div>
                            <div class="text-[10px] font-mono text-slate-500 truncate pt-1 border-t border-amber-200/60 dark:border-amber-900/60">
                                Target: <?= htmlspecialchars($s3Bucket) ?>@<?= htmlspecialchars(parse_url($s3Endpoint, PHP_URL_HOST) ?: 's3.cloudra.work') ?>
                            </div>
                        </div>

                        <!-- Driver 2: Local Server Disk -->
                        <div class="p-3.5 rounded-xl border border-slate-200/70 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center">
                                    📁 Local Disk Storage
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $driver === 'local' ? 'bg-brand-100 text-brand-700 dark:bg-brand-900 dark:text-brand-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' ?>">
                                    <?= $driver === 'local' ? 'Driver Default' : 'Disk Legacy' ?>
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600 dark:text-slate-400">Total Berkas:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white"><?= number_format($driverBreakdown['local_count']) ?> berkas</span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600 dark:text-slate-400">Ukuran Terpakai:</span>
                                <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400"><?= StorageService::formatBytes($driverBreakdown['local_bytes']) ?></span>
                            </div>
                            <div class="text-[10px] font-mono text-slate-500 truncate pt-1 border-t border-slate-200/60 dark:border-slate-700/60">
                                Path: <?= htmlspecialchars($uploadDir) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-2">
                    <a href="?action=server" class="w-full h-9 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold flex items-center justify-center transition-colors">
                        Ubah Pengaturan Driver & Disk →
                    </a>
                </div>
            </div>

            <!-- Right (2 Cols): Peringkat 10 Pengguna dengan Kuota Terbesar -->
            <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 flex items-center justify-center font-bold text-sm">
                                👥
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">10 Pengguna Pemakai Kuota Terbesar</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Pengguna yang paling banyak mengonsumsi kapasitas storage server.</p>
                            </div>
                        </div>
                        <a href="?action=users" class="text-xs font-bold text-brand-600 dark:text-brand-400 hover:underline">
                            Lihat Semua User →
                        </a>
                    </div>

                    <div class="mt-4 divide-y divide-slate-100 dark:divide-slate-800/80">
                        <?php if (empty($topUsers)): ?>
                            <div class="py-8 text-center text-xs text-slate-400">Belum ada data pengguna.</div>
                        <?php else: ?>
                            <?php foreach ($topUsers as $idx => $u): ?>
                                <?php 
                                    $used = (int)$u['storage_used'];
                                    $quota = max(1, (int)$u['storage_quota']);
                                    $pct = round(($used / $quota) * 100, 1);
                                ?>
                                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                    <div class="flex items-center space-x-2.5 min-w-0">
                                        <span class="w-5 text-center font-bold font-mono text-[11px] text-slate-400">#<?= $idx + 1 ?></span>
                                        <div class="w-7 h-7 rounded-lg bg-brand-100 dark:bg-brand-950/70 text-brand-700 dark:text-brand-300 font-bold flex items-center justify-center text-xs shrink-0">
                                            <?= strtoupper(substr($u['username'], 0, 1)) ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 dark:text-white truncate flex items-center">
                                                <?= htmlspecialchars($u['name'] ?: $u['username']) ?>
                                                <?php if ($u['role'] === 'admin'): ?>
                                                    <span class="ml-1.5 px-1 py-0.2 rounded text-[9px] bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 font-bold border border-indigo-200 dark:border-indigo-800">Admin</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-[10px] text-slate-400 truncate">@<?= htmlspecialchars($u['username']) ?> • <?= number_format((int)$u['file_count']) ?> berkas</div>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="font-mono font-bold text-slate-900 dark:text-white">
                                            <?= StorageService::formatBytes($used) ?> 
                                            <span class="text-[10px] font-normal text-slate-400">/ <?= StorageService::formatBytes($quota) ?></span>
                                        </div>
                                        <div class="flex items-center justify-end gap-1.5 mt-0.5">
                                            <div class="w-16 bg-slate-100 dark:bg-slate-800 rounded-full h-1.5 overflow-hidden">
                                                <div class="h-full rounded-full <?= $pct > 90 ? 'bg-red-500' : ($pct > 75 ? 'bg-amber-500' : 'bg-brand-500') ?>" 
                                                     style="width: <?= min(100, max(3, $pct)) ?>%"></div>
                                            </div>
                                            <span class="text-[10px] font-mono text-slate-500 font-medium"><?= $pct ?>%</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- Section 4: 50 Berkas Terbesar di Seluruh Server (Mirip Screenshot Pengguna) -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h4 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white flex items-center">
                        50 Berkas Terbesar di Seluruh Server
                    </h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Urutan berkas dari ukuran terbesar dari semua pengguna untuk memantau konsumsi storage server.</p>
                </div>
                
                <!-- Search Box for Largest Files -->
                <form method="GET" action="" class="flex items-center gap-2">
                    <input type="hidden" name="action" value="server_storage">
                    <div class="relative w-full sm:w-64">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama berkas atau user..." 
                               class="w-full h-9 pl-8 pr-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-brand-500 transition-all">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <?php if (!empty($search)): ?>
                        <a href="?action=server_storage" class="h-9 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 text-xs font-semibold flex items-center">
                            Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Table of Largest Files -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            <th class="py-3 px-4 w-12 text-center">#</th>
                            <th class="py-3 px-4 min-w-[260px]">Nama Berkas</th>
                            <th class="py-3 px-4 min-w-[160px]">Pemilik</th>
                            <th class="py-3 px-4 min-w-[130px]">Penyimpanan</th>
                            <th class="py-3 px-4 min-w-[160px]">Ukuran & Proporsi</th>
                            <th class="py-3 px-4 min-w-[110px]">Diunggah</th>
                            <th class="py-3 px-4 w-28 text-center">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-slate-700 dark:text-slate-300">
                        <?php if (empty($topFiles)): ?>
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="text-sm font-semibold text-slate-500 dark:text-slate-400">Tidak ada berkas yang ditemukan</div>
                                    <p class="text-xs text-slate-400 mt-1">Belum ada berkas diunggah atau pencarian tidak cocok.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topFiles as $idx => $f): ?>
                                <?php 
                                    $size = (int)$f['file_size'];
                                    $fileTypeInfo = StorageService::getFileTypeInfo($f['mime_type'], $f['original_name']);
                                    $propPercent = $totalServerBytes > 0 ? round(($size / $totalServerBytes) * 100, 2) : 0;
                                    $isS3 = StorageService::isS3Path($f['storage_path']);
                                    $folderLabel = !empty($f['folder_name']) ? htmlspecialchars($f['folder_name']) : 'Drive Utama';
                                ?>
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors file-row" id="row-file-<?= $f['id'] ?>">
                                    <!-- Rank Number -->
                                    <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-400">
                                        #<?= $idx + 1 ?>
                                    </td>

                                    <!-- Nama Berkas & Badge -->
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center space-x-3">
                                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg font-mono text-[10px] font-bold shrink-0 <?= $fileTypeInfo['bg'] ?>">
                                                <?= $fileTypeInfo['badge'] ?>
                                            </span>
                                            <div class="min-w-0 max-w-[280px]">
                                                <div class="font-bold text-slate-900 dark:text-white truncate" title="<?= htmlspecialchars($f['original_name']) ?>">
                                                    <?= htmlspecialchars($f['original_name']) ?>
                                                </div>
                                                <div class="text-[10px] text-slate-400 flex items-center space-x-1.5 mt-0.5 truncate">
                                                    <span>📁 <?= $folderLabel ?></span>
                                                    <span>•</span>
                                                    <span class="font-mono"><?= htmlspecialchars(substr($f['mime_type'], 0, 20)) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Pemilik Berkas -->
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center space-x-2">
                                            <div class="w-6 h-6 rounded-md bg-brand-100 dark:bg-brand-950/70 text-brand-700 dark:text-brand-300 font-bold flex items-center justify-center text-[10px] shrink-0">
                                                <?= strtoupper(substr($f['username'], 0, 1)) ?>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-slate-900 dark:text-white truncate">
                                                    <?= htmlspecialchars($f['user_name'] ?: $f['username']) ?>
                                                </div>
                                                <div class="text-[10px] text-slate-400 truncate">@<?= htmlspecialchars($f['username']) ?></div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Lokasi Driver (S3 vs Local) -->
                                    <td class="py-3.5 px-4">
                                        <?php if ($isS3): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200/80 dark:border-amber-800">
                                                ☁️ Cloudra S3
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                                📁 Disk Server
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Ukuran & Proporsi Terhadap Server -->
                                    <td class="py-3.5 px-4">
                                        <div class="font-mono font-bold text-slate-900 dark:text-white">
                                            <?= StorageService::formatBytes($size) ?>
                                            <span class="text-[10px] font-normal text-slate-400 ml-1"><?= $propPercent ?>% server</span>
                                        </div>
                                        <div class="w-28 bg-slate-100 dark:bg-slate-800 rounded-full h-1.5 overflow-hidden mt-1">
                                            <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-indigo-600" 
                                                 style="width: <?= min(100, max(2, $propPercent)) ?>%"></div>
                                        </div>
                                    </td>

                                    <!-- Tanggal Diunggah -->
                                    <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 text-[11px] font-mono whitespace-nowrap">
                                        <?= date('d M Y', strtotime($f['created_at'])) ?>
                                    </td>

                                    <!-- Aksi Cepat -->
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center space-x-1">
                                            <!-- Download Link -->
                                            <a href="?action=download_direct&id=<?= $f['id'] ?>" target="_blank"
                                               class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 transition-colors" 
                                               title="Unduh Berkas">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                            </a>
                                            
                                            <!-- Delete Button -->
                                            <button type="button" onclick="adminDeleteFile(<?= $f['id'] ?>, '<?= htmlspecialchars(addslashes($f['original_name'])) ?>', '<?= StorageService::formatBytes($size) ?>')"
                                                    class="w-7 h-7 rounded-lg border border-red-200 dark:border-red-900/50 hover:bg-red-50 dark:hover:bg-red-950/50 flex items-center justify-center text-red-600 dark:text-red-400 transition-colors" 
                                                    title="Hapus Berkas (Admin)">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-850 text-xs text-slate-500 dark:text-slate-400 flex items-center justify-between">
                <span>Menampilkan maksimal <strong>50</strong> berkas terbesar di seluruh sistem.</span>
                <span class="font-mono">Total Server: <strong><?= StorageService::formatBytes($driverBreakdown['total_bytes']) ?></strong></span>
            </div>
        </div>

    </main>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center space-x-3 text-red-600 dark:text-red-400">
                <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-950 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Konfirmasi Hapus Berkas Server</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>

            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed" id="deleteModalMessage">
                Apakah Anda yakin ingin menghapus berkas ini secara permanen dari server?
            </p>

            <div class="flex items-center justify-end space-x-2.5 pt-2">
                <button type="button" onclick="closeDeleteModal()" 
                        class="h-9 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 transition-colors">
                    Batal
                </button>
                <button type="button" id="btnConfirmDelete" onclick="executeAdminDelete()"
                        class="h-9 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-xs transition-colors">
                    Hapus Berkas
                </button>
            </div>
        </div>
    </div>

</div>

<script>
const csrfToken = document.getElementById('serverStorageApp').dataset.csrf;
let fileToDeleteId = null;

function adminDeleteFile(id, name, size) {
    fileToDeleteId = id;
    document.getElementById('deleteModalMessage').innerHTML = 
        `Apakah Anda yakin ingin menghapus berkas <strong>${name}</strong> (${size}) secara permanen? Berkas akan dihapus dari storage fisik/S3 dan kuota pemilik akan otomatis dikembalikan.`;
    document.getElementById('deleteConfirmModal').classList.remove('hidden');
}

function closeDeleteModal() {
    fileToDeleteId = null;
    document.getElementById('deleteConfirmModal').classList.add('hidden');
}

async function executeAdminDelete() {
    if (!fileToDeleteId) return;
    const btn = document.getElementById('btnConfirmDelete');
    btn.disabled = true;
    btn.innerHTML = 'Menghapus...';

    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    formData.append('file_id', fileToDeleteId);

    try {
        const res = await fetch('?action=admin_delete_file', { method: 'POST', body: formData });
        const json = await res.json();
        if (json.success) {
            const row = document.getElementById('row-file-' + fileToDeleteId);
            if (row) {
                row.remove();
            }
            closeDeleteModal();
            // Tampilkan feedback notifikasi
            alert('✓ Berkas berhasil dihapus permanen oleh admin.');
            window.location.reload();
        } else {
            alert('✗ ' + (json.error || 'Gagal menghapus berkas.'));
        }
    } catch (e) {
        alert('✗ Terjadi kesalahan saat menghapus berkas.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Hapus Berkas';
    }
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
