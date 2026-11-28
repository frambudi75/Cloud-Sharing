<?php
$pageTitle = 'Masuk ke Akun - Cloud Sharing Drive';
require_once dirname(__DIR__) . '/layouts/header.php';
?>

<style>
    /* macOS-style Shake on Login Error */
    @keyframes shakeError {
        0%, 100% { transform: translateX(0); }
        20%, 60% { transform: translateX(-8px); }
        40%, 80% { transform: translateX(8px); }
    }
    .shake-error {
        animation: shakeError 0.45s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
    }

    /* Ambient Subtle Floating Motion */
    @keyframes heroFloat {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-6px); }
    }
    .animate-hero-float {
        animation: heroFloat 5s ease-in-out infinite;
    }
</style>

<div class="min-h-screen flex flex-col lg:flex-row bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 font-sans selection:bg-brand-500 selection:text-white">

    <!-- LEFT PANEL: Hero Showcase (Desktop & Tablet Landscape) -->
    <div class="hidden lg:flex lg:w-[48%] xl:w-[50%] relative flex-col justify-between p-10 xl:p-14 bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-white overflow-hidden border-r border-slate-800/80">
        
        <!-- Ambient Radial Glows -->
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-brand-600/25 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#1e293b_1px,transparent_1px),linear-gradient(to_bottom,#1e293b_1px,transparent_1px)] bg-[size:3.5rem_3.5rem] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_50%,#000_70%,transparent_100%)] opacity-25 pointer-events-none"></div>

        <!-- Left Header: Brand Logo & Version -->
        <div class="relative z-10 flex items-center space-x-3">
            <div class="h-10 w-10 rounded-2xl bg-brand-600 flex items-center justify-center shadow-lg shadow-brand-500/30 border border-brand-400/30">
                <img src="assets/img/favicon.svg" alt="Cloud Sharing Logo" class="h-6 w-6 drop-shadow">
            </div>
            <div>
                <div class="flex items-center space-x-2">
                    <span class="font-extrabold text-white text-lg tracking-tight">Cloud Sharing</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-500/20 text-brand-300 border border-brand-400/30 font-mono">v<?= APP_VERSION ?></span>
                </div>
                <p class="text-[11px] text-slate-400 font-mono">PHP 8.5 • Cloudra S3 • Redis Powered</p>
            </div>
        </div>

        <!-- Left Showcase: Headline & Interactive Mockup Stack -->
        <div class="relative z-10 my-auto py-8 max-w-lg">
            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-brand-500/10 text-brand-300 border border-brand-500/20 mb-4 backdrop-blur-md">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-400 mr-2 animate-pulse"></span>
                Penyimpanan Awan Mandiri Berkecepatan Tinggi
            </div>

            <h1 class="text-3xl xl:text-4xl font-extrabold tracking-tight leading-tight text-white mb-4">
                Kelola & Bagikan Berkas dengan Kendali Penuh.
            </h1>
            <p class="text-sm text-slate-300 leading-relaxed mb-8">
                Ruang penyimpanan berkas pribadi dan tim berkecepatan tinggi dengan integrasi langsung ke Object Storage S3, pratinjau instan (*QuickLook*), dan enkripsi tautan.
            </p>

            <!-- Floating Mockup Card 1: Live S3 File Transfer -->
            <div class="animate-hero-float bg-slate-900/80 backdrop-blur-xl border border-slate-700/60 rounded-2xl p-4 shadow-2xl mb-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-3">
                        <div class="h-10 w-10 rounded-xl bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 flex items-center justify-center font-mono font-bold text-xs shrink-0">
                            EXE
                        </div>
                        <div class="truncate max-w-[220px]">
                            <h4 class="text-xs font-bold text-white truncate">MicroSIP-3.23.6.exe</h4>
                            <p class="text-[11px] text-slate-400 font-mono">9.1 MB • Direct Stream</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                        ✓ Cloudra S3
                    </span>
                </div>
                <!-- Shimmering Progress Bar -->
                <div class="w-full bg-slate-800 rounded-full h-2 overflow-hidden">
                    <div class="h-2 rounded-full bg-emerald-500 transition-all" style="width: 100%"></div>
                </div>
                <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono mt-2">
                    <span>Status: Tersimpan Permanen</span>
                    <span class="text-emerald-400 font-semibold">100% Selesai</span>
                </div>
            </div>

            <!-- Floating Mockup Card 2: Feature Matrix Badges -->
            <div class="grid grid-cols-2 gap-2.5 text-xs text-slate-300">
                <div class="p-2.5 rounded-xl bg-slate-900/60 backdrop-blur-md border border-slate-800 flex items-center space-x-2">
                    <svg class="w-4 h-4 text-brand-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    <span class="truncate font-medium">Direct Stream 50MB</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-900/60 backdrop-blur-md border border-slate-800 flex items-center space-x-2">
                    <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z"></path></svg>
                    <span class="truncate font-medium">Cloudra S3 Ready</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-900/60 backdrop-blur-md border border-slate-800 flex items-center space-x-2">
                    <svg class="w-4 h-4 text-sky-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    <span class="truncate font-medium">Mac-Style QuickLook</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-900/60 backdrop-blur-md border border-slate-800 flex items-center space-x-2">
                    <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <span class="truncate font-medium">Proteksi Sandi & Link</span>
                </div>
            </div>
        </div>

        <!-- Left Footer: Real-time Status -->
        <div class="relative z-10 flex items-center space-x-2 text-xs text-slate-400 font-mono">
            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span>Server Siap • Latensi Rendah • Zero Dependency</span>
        </div>

    </div>

    <!-- RIGHT PANEL: Authentication Form -->
    <div class="w-full lg:w-[52%] xl:w-[50%] flex flex-col justify-between p-6 sm:p-12 relative z-10">

        <!-- Top Bar: Mobile Logo & Theme Toggle -->
        <div class="flex items-center justify-between pb-6 sm:pb-8">
            <!-- Mobile Brand (Visible only < lg) -->
            <div class="flex lg:hidden items-center space-x-2.5">
                <img src="assets/img/favicon.svg" alt="Cloud Sharing Logo" class="h-7 w-7 rounded-xl shadow-xs">
                <span class="font-extrabold text-slate-900 dark:text-white text-base tracking-tight">Cloud Sharing</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 dark:bg-brand-950/60 dark:text-brand-300 border border-brand-200/60 dark:border-brand-800/40">v<?= APP_VERSION ?></span>
            </div>
            <div class="hidden lg:block"></div>

            <!-- Dark / Light Mode Toggle Button -->
            <button type="button" id="themeToggleBtn" onclick="toggleDarkMode()" 
                    class="h-9 w-9 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 transition-all shadow-2xs btn-tactile" 
                    title="Ganti Mode Terang / Gelap">
                <svg id="themeIconSun" class="w-4 h-4 hidden text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <svg id="themeIconMoon" class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
            </button>
        </div>

        <!-- Center Form Card -->
        <div class="w-full max-w-md mx-auto my-auto py-2">
            
            <div class="bg-white dark:bg-slate-900 p-8 sm:p-9 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-xl shadow-slate-200/40 dark:shadow-none transition-all <?= !empty($error) ? 'shake-error' : '' ?>">

                <!-- Card Header -->
                <div class="mb-6">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-brand-50 text-brand-700 dark:bg-brand-950/70 dark:text-brand-300 mb-2 uppercase tracking-wider">
                        Masuk Sistem
                    </span>
                    <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        Selamat Datang Kembali
                    </h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Akses ruang penyimpanan berkas dan kelola dokumen Anda.
                    </p>
                </div>

                <!-- Error Notice with Shake Feedback -->
                <?php if (!empty($error)): ?>
                    <div class="mb-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 p-3.5 border border-rose-200 dark:border-rose-900/60" role="alert">
                        <div class="flex items-start">
                            <div class="flex-shrink-0 text-rose-600 dark:text-rose-400 mt-0.5">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div class="ml-2.5">
                                <p class="text-xs font-semibold text-rose-800 dark:text-rose-200 leading-snug"><?= htmlspecialchars($error) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <form class="space-y-4" action="?action=do_login" method="POST" id="loginForm" onsubmit="handleLoginSubmit(event)">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                    <!-- Field 1: Username / Email -->
                    <div>
                        <label for="username" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Nama Pengguna atau Email
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                            <input id="username" name="username" type="text" autocomplete="username" required autofocus
                                class="block w-full h-11 pl-10 pr-3.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-500/15 text-sm transition-all"
                                placeholder="Masukkan username atau email">
                        </div>
                    </div>

                    <!-- Field 2: Password with Show/Hide Toggle & Caps Lock Warning -->
                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                            </div>
                            <input id="password" name="password" type="password" autocomplete="current-password" required
                                class="block w-full h-11 pl-10 pr-10 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-500/15 text-sm transition-all"
                                placeholder="••••••••">
                            <button type="button" onclick="togglePasswordVisibility()" 
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors focus:outline-none"
                                    title="Tampilkan atau sembunyikan kata sandi">
                                <svg id="eyeIconOpen" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg id="eyeIconClosed" class="h-4 w-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path>
                                </svg>
                            </button>
                        </div>

                        <!-- Caps Lock Warning Tooltip -->
                        <div id="capsLockWarning" class="hidden mt-2 p-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 flex items-center text-xs text-amber-700 dark:text-amber-300">
                            <svg class="w-4 h-4 mr-1.5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                            <span><strong>Peringatan:</strong> Tombol Caps Lock sedang aktif.</span>
                        </div>
                    </div>

                    <!-- Options Row: Remember Me & Reset info -->
                    <div class="flex items-center justify-between text-xs pt-1">
                        <label class="flex items-center space-x-2 cursor-pointer select-none">
                            <input type="checkbox" name="remember_me" value="1" checked
                                   class="h-4 w-4 rounded border-slate-300 dark:border-slate-700 text-brand-600 focus:ring-brand-500 cursor-pointer">
                            <span class="text-slate-600 dark:text-slate-400 font-medium">Ingat saya (30 hari)</span>
                        </label>
                        <span class="text-slate-400 dark:text-slate-500 text-[11px]" title="Hubungi administrator sistem jika Anda lupa kata sandi akun">
                            Lupa sandi?
                        </span>
                    </div>

                    <!-- Submit Button with Tactile Physics -->
                    <div class="pt-2">
                        <button type="submit" id="submitBtn"
                            class="relative flex w-full justify-center items-center h-11 rounded-xl bg-brand-600 hover:bg-brand-700 active:scale-[0.97] text-sm font-bold text-white shadow-md shadow-brand-600/20 transition-all btn-tactile">
                            <span id="btnText">Masuk ke Cloud Drive &rarr;</span>
                            <svg id="btnSpinner" class="hidden animate-spin ml-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </button>
                    </div>
                </form>

            </div>

            <!-- Security Assurance Note -->
            <p class="text-center text-[11px] text-slate-400 dark:text-slate-500 mt-4">
                Dilindungi dengan sesi terenkripsi SSL/TLS & perlindungan brute-force otomatis.
            </p>

        </div>

        <!-- Footer Copyright & Author Links -->
        <div class="text-center text-xs text-slate-400 dark:text-slate-500 pt-4 font-mono space-x-2">
            <span>&copy; <?= date('Y') ?> Cloud Sharing</span>
            <span>•</span>
            <a href="https://github.com/frambudi75" target="_blank" rel="noopener noreferrer" class="hover:text-brand-600 dark:hover:text-brand-400 underline transition-colors">Habib Frambudi (@frambudi75)</a>
            <span>•</span>
            <a href="?action=about" class="hover:text-brand-600 dark:hover:text-brand-400 underline transition-colors">Tentang Aplikasi</a>
        </div>

    </div>

</div>

<script>
    // Toggle Password Visibility
    function togglePasswordVisibility() {
        const passwordInput = document.getElementById('password');
        const eyeOpen = document.getElementById('eyeIconOpen');
        const eyeClosed = document.getElementById('eyeIconClosed');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeOpen.classList.add('hidden');
            eyeClosed.classList.remove('hidden');
        } else {
            passwordInput.type = 'password';
            eyeOpen.classList.remove('hidden');
            eyeClosed.classList.add('hidden');
        }
    }

    // Caps Lock Detection
    const passwordInput = document.getElementById('password');
    const capsLockWarning = document.getElementById('capsLockWarning');

    if (passwordInput && capsLockWarning) {
        passwordInput.addEventListener('keyup', (e) => {
            if (e.getModifierState && e.getModifierState('CapsLock')) {
                capsLockWarning.classList.remove('hidden');
            } else {
                capsLockWarning.classList.add('hidden');
            }
        });
        passwordInput.addEventListener('keydown', (e) => {
            if (e.getModifierState && e.getModifierState('CapsLock')) {
                capsLockWarning.classList.remove('hidden');
            } else {
                capsLockWarning.classList.add('hidden');
            }
        });
    }

    // Form Submission Feedback
    function handleLoginSubmit(e) {
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const spinner = document.getElementById('btnSpinner');

        btnText.textContent = 'Memverifikasi...';
        spinner.classList.remove('hidden');
        btn.classList.add('opacity-80', 'cursor-wait');
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
