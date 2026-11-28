<?php
$pageTitle = 'Masuk - Cloud Sharing';
require_once dirname(__DIR__) . '/layouts/header.php';
?>

<style>
    /* Subtle shake on login error */
    @keyframes shakeError {
        0%, 100% { transform: translateX(0); }
        20%, 60% { transform: translateX(-6px); }
        40%, 80% { transform: translateX(6px); }
    }
    .shake-error {
        animation: shakeError 0.4s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
    }

    /* Subtle Authentic Indonesian Batik Kawung Motif */
    .bg-batik-pattern {
        background-color: #f8fafc;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cg fill='none' stroke='%230f172a' stroke-width='1.2' stroke-opacity='0.045'%3E%3Cellipse cx='40' cy='24' rx='8' ry='16'/%3E%3Cellipse cx='40' cy='56' rx='8' ry='16'/%3E%3Cellipse cx='24' cy='40' rx='16' ry='8'/%3E%3Cellipse cx='56' cy='40' rx='16' ry='8'/%3E%3Ccircle cx='40' cy='40' r='3' fill='%230f172a' fill-opacity='0.045'/%3E%3Ccircle cx='40' cy='24' r='1.5' fill='%230f172a' fill-opacity='0.045'/%3E%3Ccircle cx='40' cy='56' r='1.5' fill='%230f172a' fill-opacity='0.045'/%3E%3Ccircle cx='24' cy='40' r='1.5' fill='%230f172a' fill-opacity='0.045'/%3E%3Ccircle cx='56' cy='40' r='1.5' fill='%230f172a' fill-opacity='0.045'/%3E%3Cellipse cx='0' cy='24' rx='8' ry='16'/%3E%3Cellipse cx='24' cy='0' rx='16' ry='8'/%3E%3Ccircle cx='0' cy='0' r='3' fill='%230f172a' fill-opacity='0.045'/%3E%3Cellipse cx='80' cy='24' rx='8' ry='16'/%3E%3Cellipse cx='56' cy='0' rx='16' ry='8'/%3E%3Ccircle cx='80' cy='0' r='3' fill='%230f172a' fill-opacity='0.045'/%3E%3Cellipse cx='0' cy='56' rx='8' ry='16'/%3E%3Cellipse cx='24' cy='80' rx='16' ry='8'/%3E%3Ccircle cx='0' cy='80' r='3' fill='%230f172a' fill-opacity='0.045'/%3E%3Cellipse cx='80' cy='56' rx='8' ry='16'/%3E%3Cellipse cx='56' cy='80' rx='16' ry='8'/%3E%3Ccircle cx='80' cy='80' r='3' fill='%230f172a' fill-opacity='0.045'/%3E%3Cpath d='M40 0 L43 5 L40 10 L37 5 Z' fill='%230f172a' fill-opacity='0.045'/%3E%3Cpath d='M40 70 L43 75 L40 80 L37 75 Z' fill='%230f172a' fill-opacity='0.045'/%3E%3Cpath d='M0 40 L5 43 L10 40 L5 37 Z' fill='%230f172a' fill-opacity='0.045'/%3E%3Cpath d='M70 40 L75 43 L80 40 L75 37 Z' fill='%230f172a' fill-opacity='0.045'/%3E%3C/g%3E%3C/svg%3E");
    }

    .dark .bg-batik-pattern {
        background-color: #020617;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cg fill='none' stroke='%23ffffff' stroke-width='1.2' stroke-opacity='0.04'%3E%3Cellipse cx='40' cy='24' rx='8' ry='16'/%3E%3Cellipse cx='40' cy='56' rx='8' ry='16'/%3E%3Cellipse cx='24' cy='40' rx='16' ry='8'/%3E%3Cellipse cx='56' cy='40' rx='16' ry='8'/%3E%3Ccircle cx='40' cy='40' r='3' fill='%23ffffff' fill-opacity='0.04'/%3E%3Ccircle cx='40' cy='24' r='1.5' fill='%23ffffff' fill-opacity='0.04'/%3E%3Ccircle cx='40' cy='56' r='1.5' fill='%23ffffff' fill-opacity='0.04'/%3E%3Ccircle cx='24' cy='40' r='1.5' fill='%23ffffff' fill-opacity='0.04'/%3E%3Ccircle cx='56' cy='40' r='1.5' fill='%23ffffff' fill-opacity='0.04'/%3E%3Cellipse cx='0' cy='24' rx='8' ry='16'/%3E%3Cellipse cx='24' cy='0' rx='16' ry='8'/%3E%3Ccircle cx='0' cy='0' r='3' fill='%23ffffff' fill-opacity='0.04'/%3E%3Cellipse cx='80' cy='24' rx='8' ry='16'/%3E%3Cellipse cx='56' cy='0' rx='16' ry='8'/%3E%3Ccircle cx='80' cy='0' r='3' fill='%23ffffff' fill-opacity='0.04'/%3E%3Cellipse cx='0' cy='56' rx='8' ry='16'/%3E%3Cellipse cx='24' cy='80' rx='16' ry='8'/%3E%3Ccircle cx='0' cy='80' r='3' fill='%23ffffff' fill-opacity='0.04'/%3E%3Cellipse cx='80' cy='56' rx='8' ry='16'/%3E%3Cellipse cx='56' cy='80' rx='16' ry='8'/%3E%3Ccircle cx='80' cy='80' r='3' fill='%23ffffff' fill-opacity='0.04'/%3E%3Cpath d='M40 0 L43 5 L40 10 L37 5 Z' fill='%23ffffff' fill-opacity='0.04'/%3E%3Cpath d='M40 70 L43 75 L40 80 L37 75 Z' fill='%23ffffff' fill-opacity='0.04'/%3E%3Cpath d='M0 40 L5 43 L10 40 L5 37 Z' fill='%23ffffff' fill-opacity='0.04'/%3E%3Cpath d='M70 40 L75 43 L80 40 L75 37 Z' fill='%23ffffff' fill-opacity='0.04'/%3E%3C/g%3E%3C/svg%3E");
    }
</style>

<div class="min-h-screen flex flex-col justify-between bg-batik-pattern text-slate-900 dark:text-slate-100 font-sans antialiased p-4 sm:p-6">

    <!-- Top Navigation: Theme Toggle -->
    <header class="w-full max-w-sm mx-auto flex items-center justify-end">
        <button type="button" id="themeToggleBtn" onclick="toggleDarkMode()" 
                class="h-8 w-8 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-400 transition-colors" 
                title="Ganti Mode Terang / Gelap">
            <svg id="themeIconSun" class="w-4 h-4 hidden text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
            <svg id="themeIconMoon" class="w-4 h-4 text-slate-600 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
        </button>
    </header>

    <!-- Center: Grounded Minimalist Login Box -->
    <main class="w-full max-w-sm mx-auto my-auto">

        <!-- Brand Icon & Header -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center h-12 w-12 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs mb-3.5">
                <img src="assets/img/favicon.svg" alt="Cloud Sharing Logo" class="h-6 w-6">
            </div>
            <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                Cloud Sharing
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Penyimpanan berkas mandiri • Masuk ke akun Anda
            </p>
        </div>

        <!-- Login Form Card -->
        <div class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-slate-200/90 dark:border-slate-800 rounded-2xl shadow-sm p-6 sm:p-7 <?= !empty($error) ? 'shake-error' : '' ?>">

            <!-- Error Notice -->
            <?php if (!empty($error)): ?>
                <div class="mb-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 p-3 border border-rose-200 dark:border-rose-900/60 flex items-start gap-2.5" role="alert">
                    <svg class="h-4 w-4 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd"/>
                    </svg>
                    <span class="text-xs font-medium text-rose-800 dark:text-rose-200 leading-snug"><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form class="space-y-4" action="?action=do_login" method="POST" id="loginForm" onsubmit="handleLoginSubmit(event)">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                <!-- Field 1: Username / Email -->
                <div>
                    <label for="username" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Nama Pengguna atau Email
                    </label>
                    <input id="username" name="username" type="text" autocomplete="username" required autofocus
                           class="block w-full h-10 px-3 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-slate-900 dark:focus:border-white focus:ring-1 focus:ring-slate-900 dark:focus:ring-white text-xs sm:text-sm transition-colors outline-none"
                           placeholder="username atau email">
                </div>

                <!-- Field 2: Password with Show/Hide Toggle & Caps Lock Warning -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Kata Sandi
                        </label>
                    </div>
                    <div class="relative">
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                               class="block w-full h-10 pl-3 pr-10 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-slate-900 dark:focus:border-white focus:ring-1 focus:ring-slate-900 dark:focus:ring-white text-xs sm:text-sm transition-colors outline-none"
                               placeholder="••••••••">
                        <button type="button" onclick="togglePasswordVisibility()" 
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors focus:outline-none"
                                title="Tampilkan / sembunyikan kata sandi">
                            <svg id="eyeIconOpen" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <svg id="eyeIconClosed" class="h-4 w-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Caps Lock Alert -->
                    <div id="capsLockWarning" class="hidden mt-2 p-2 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 flex items-center text-[11px] text-amber-700 dark:text-amber-300">
                        <svg class="w-3.5 h-3.5 mr-1.5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span>Caps Lock sedang aktif.</span>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between text-xs pt-0.5">
                    <label class="flex items-center space-x-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember_me" value="1" checked
                               class="h-4 w-4 rounded border-slate-300 dark:border-slate-700 text-slate-900 focus:ring-slate-900 dark:focus:ring-white cursor-pointer">
                        <span class="text-slate-600 dark:text-slate-400">Ingat saya (30 hari)</span>
                    </label>
                </div>

                <!-- Submit Button: Solid Linear/Vercel Style -->
                <div class="pt-2">
                    <button type="submit" id="submitBtn"
                            class="w-full h-10 rounded-lg bg-slate-900 hover:bg-slate-800 text-white dark:bg-white dark:text-slate-950 dark:hover:bg-slate-100 font-semibold text-xs transition-colors flex items-center justify-center active:scale-[0.98]">
                        <span id="btnText">Masuk</span>
                        <svg id="btnSpinner" class="hidden animate-spin ml-2 h-3.5 w-3.5 text-current" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                </div>
            </form>

        </div>

    </main>

    <!-- Clean Footer -->
    <footer class="w-full max-w-sm mx-auto text-center text-[11px] text-slate-400 dark:text-slate-500 font-mono py-2 flex items-center justify-center gap-2">
        <span>&copy; <?= date('Y') ?> Cloud Sharing</span>
        <span>•</span>
        <a href="https://github.com/frambudi75" target="_blank" rel="noopener noreferrer" class="hover:text-slate-600 dark:hover:text-slate-300 underline transition-colors">@frambudi75</a>
        <span>•</span>
        <span>v<?= APP_VERSION ?></span>
    </footer>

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
        ['keyup', 'keydown'].forEach(evt => {
            passwordInput.addEventListener(evt, (e) => {
                if (e.getModifierState && e.getModifierState('CapsLock')) {
                    capsLockWarning.classList.remove('hidden');
                } else {
                    capsLockWarning.classList.add('hidden');
                }
            });
        });
    }

    // Form Submission Feedback
    function handleLoginSubmit(e) {
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const spinner = document.getElementById('btnSpinner');

        btnText.textContent = 'Memverifikasi...';
        spinner.classList.remove('hidden');
        btn.classList.add('opacity-75', 'cursor-wait');
    }
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
