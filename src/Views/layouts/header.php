<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <title><?= htmlspecialchars($pageTitle ?? 'Cloud Storage & File Sharing') ?></title>

    <!-- Browser Taskbar & Tab Favicon (SVG & High-Res Data URI for Instant Zero-Latency Render) -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%234338ca'/%3E%3Cstop offset='50%25' stop-color='%234f46e5'/%3E%3Cstop offset='100%25' stop-color='%236366f1'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='url(%23g)'/%3E%3Cpath d='M22 45h20a9 9 0 0 0 1.8-17.8 13 13 0 0 0-25.1-1.2 8.5 8.5 0 0 0 3.3 17z' fill='%23ffffff'/%3E%3Ccircle cx='28' cy='34' r='3' fill='%234f46e5'/%3E%3Ccircle cx='37' cy='29' r='2.5' fill='%234f46e5'/%3E%3Ccircle cx='37' cy='39' r='2.5' fill='%234f46e5'/%3E%3Cpath d='M28 34l9-5M28 34l9 5' stroke='%234f46e5' stroke-width='2' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="alternate icon" href="favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="assets/img/favicon.svg">

    <!-- Progressive Web App (PWA) Manifest & Meta -->
    <link rel="manifest" href="manifest.json">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="CloudShare">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js').catch(err => {
                    console.debug('PWA ServiceWorker registration notice:', err);
                });
            });
        }
    </script>

    <!-- Google Fonts: Plus Jakarta Sans for crisp modern typography -->
    <link rel="dns-prefetch" href="//cdn.tailwindcss.com">
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Dark Mode Immediate Pre-render Script -->
    <script>
        try {
            if (localStorage.getItem('drive_theme') === 'dark' || (!('drive_theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        } catch (e) {}

        function syncThemeIcons(isDark) {
            document.querySelectorAll('#themeToggleBtn').forEach(btn => {
                const sun = btn.querySelector('#themeIconSun') || btn.querySelector('svg:first-child');
                const moon = btn.querySelector('#themeIconMoon') || btn.querySelector('svg:last-child');
                if (sun && moon) {
                    if (isDark) {
                        sun.classList.remove('hidden');
                        moon.classList.add('hidden');
                    } else {
                        sun.classList.add('hidden');
                        moon.classList.remove('hidden');
                    }
                }
            });
        }

        window.toggleDarkMode = function () {
            const isDark = document.documentElement.classList.toggle('dark');
            try {
                localStorage.setItem('drive_theme', isDark ? 'dark' : 'light');
            } catch (e) {}
            syncThemeIcons(isDark);
        };

        document.addEventListener('DOMContentLoaded', function () {
            syncThemeIcons(document.documentElement.classList.contains('dark'));
        });
    </script>

    <!-- Tailwind CSS CDN untuk standalone & XAMPP native -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            200: '#c7d2fe',
                            300: '#a5b4fc',
                            400: '#818cf8',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            800: '#3730a3',
                            900: '#312e81',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Modern Slate Dark Mode Styles */
        html.dark, html.dark body {
            background-color: #0b0f19 !important;
            color: #f1f5f9 !important;
        }
        html.dark .bg-white {
            background-color: #111827 !important;
            color: #f1f5f9 !important;
        }
        html.dark .bg-slate-50, html.dark .bg-slate-50\/70, html.dark .bg-slate-50\/60, html.dark .bg-slate-50\/80 {
            background-color: #0b0f19 !important;
        }
        html.dark .bg-slate-100 {
            background-color: #1f2937 !important;
            color: #e2e8f0 !important;
        }
        html.dark .border-slate-200, html.dark .border-slate-200\/80, html.dark .border-slate-200\/70, html.dark .border-slate-200\/60, html.dark .border-slate-100, html.dark .border-slate-300 {
            border-color: #1f2937 !important;
        }
        html.dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-slate-200 > :not([hidden]) ~ :not([hidden]) {
            border-color: #1f2937 !important;
        }
        html.dark .text-slate-900, html.dark .text-slate-800, html.dark .text-slate-700 {
            color: #f3f4f6 !important;
        }
        html.dark .text-slate-600, html.dark .text-slate-500, html.dark .text-slate-400 {
            color: #94a3b8 !important;
        }
        html.dark header {
            background-color: rgba(17, 24, 39, 0.95) !important;
            border-color: #1f2937 !important;
        }
        html.dark input, html.dark select, html.dark textarea {
            background-color: #111827 !important;
            color: #f3f4f6 !important;
            border-color: #374151 !important;
        }
        html.dark .file-row:hover, html.dark .user-row:hover {
            background-color: #1e293b !important;
        }
        html.dark .file-card {
            background-color: #111827 !important;
            border-color: #1f2937 !important;
        }
        html.dark .file-card:hover {
            border-color: #6366f1 !important;
        }
        html.dark .sidebar-nav-active {
            background-color: #1e1b4b !important;
            color: #818cf8 !important;
        }
        /* Comprehensive Dark Mode Hover & Interactive Elements */
        html.dark .hover\:bg-slate-50:hover,
        html.dark .hover\:bg-slate-100:hover,
        html.dark .hover\:bg-slate-200:hover,
        html.dark .hover\:bg-slate-50\/70:hover,
        html.dark .hover\:bg-slate-50\/60:hover,
        html.dark .hover\:bg-slate-50\/50:hover,
        html.dark .hover\:bg-white:hover,
        html.dark .hover\:bg-gray-50:hover,
        html.dark .hover\:bg-gray-100:hover,
        html.dark [class*="hover:bg-slate-50"]:hover,
        html.dark [class*="hover:bg-slate-100"]:hover,
        html.dark [class*="hover:bg-white"]:hover {
            background-color: #1e293b !important;
            color: #f8fafc !important;
        }
        html.dark .hover\:bg-rose-50:hover,
        html.dark .hover\:bg-red-50:hover,
        html.dark [class*="hover:bg-rose-50"]:hover,
        html.dark [class*="hover:bg-red-50"]:hover {
            background-color: rgba(225, 29, 72, 0.2) !important;
            color: #fb7185 !important;
        }
        html.dark .hover\:bg-emerald-50:hover,
        html.dark [class*="hover:bg-emerald-50"]:hover {
            background-color: rgba(16, 185, 129, 0.2) !important;
            color: #34d399 !important;
        }
        html.dark .hover\:bg-brand-50:hover,
        html.dark [class*="hover:bg-brand-50"]:hover {
            background-color: rgba(99, 102, 241, 0.2) !important;
            color: #a5b4fc !important;
        }
        html.dark .hover\:bg-amber-50:hover,
        html.dark [class*="hover:bg-amber-50"]:hover {
            background-color: rgba(245, 158, 11, 0.2) !important;
            color: #fbbf24 !important;
        }
        /* Dark mode dropdowns, popovers, and context menus */
        html.dark #userDropdownMenu,
        html.dark #fileContextMenu,
        html.dark .action-menu-dropdown {
            background-color: #111827 !important;
            border-color: #1f2937 !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5), 0 8px 10px -6px rgba(0, 0, 0, 0.4) !important;
        }
        html.dark #userDropdownMenu a:hover,
        html.dark #fileContextMenu button:hover,
        html.dark #fileContextMenu a:hover,
        html.dark .action-menu-dropdown button:hover,
        html.dark .action-menu-dropdown a:hover {
            background-color: #1e293b !important;
            color: #f8fafc !important;
        }
        /* Dark mode selection highlights */
        html.dark .file-card.is-selected {
            border-color: #818cf8 !important;
            background-color: rgba(99, 102, 241, 0.2) !important;
            box-shadow: 0 0 0 2px rgba(129, 140, 248, 0.4) !important;
        }
        html.dark .file-row.is-selected {
            background-color: rgba(99, 102, 241, 0.2) !important;
        }
        /* Badge backgrounds in dark mode */
        html.dark .bg-indigo-50, html.dark .bg-brand-50, html.dark .bg-blue-50, html.dark .bg-sky-50 {
            background-color: rgba(99, 102, 241, 0.15) !important;
        }
        html.dark .bg-emerald-50, html.dark .bg-teal-50 {
            background-color: rgba(16, 185, 129, 0.15) !important;
        }
        html.dark .bg-amber-50 {
            background-color: rgba(245, 158, 11, 0.15) !important;
        }
        html.dark .bg-red-50, html.dark .bg-rose-50 {
            background-color: rgba(244, 63, 94, 0.15) !important;
        }
        html.dark .bg-purple-50 {
            background-color: rgba(168, 85, 247, 0.15) !important;
        }
        html.dark .bg-cyan-50 {
            background-color: rgba(6, 182, 212, 0.15) !important;
        }
        html.dark .bg-emerald-100 {
            background-color: rgba(16, 185, 129, 0.2) !important;
            color: #34d399 !important;
        }
        html.dark .bg-brand-100, html.dark .bg-indigo-100 {
            background-color: rgba(99, 102, 241, 0.2) !important;
            color: #818cf8 !important;
        }
        html.dark .bg-amber-100 {
            background-color: rgba(245, 158, 11, 0.2) !important;
            color: #fbbf24 !important;
        }
        html.dark .bg-rose-100, html.dark .bg-red-100 {
            background-color: rgba(244, 63, 94, 0.2) !important;
            color: #f87171 !important;
        }
        html.dark .bg-slate-200 {
            background-color: #334155 !important;
        }
        /* Modern Typography & Focus */
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        *:focus-visible {
            outline: 2px solid #6366f1;
            outline-offset: 2px;
        }
        /* Custom scrollbar for clean aesthetic */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        html.dark ::-webkit-scrollbar-track {
            background: #0b0f19;
        }
        html.dark ::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }
        html.dark ::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }
        /* Smooth thumbnail loading shimmer */
        @keyframes thumbShimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        .thumb-skeleton {
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: thumbShimmer 1.6s infinite linear;
        }
        html.dark .thumb-skeleton {
            background: linear-gradient(90deg, #111827 25%, #1e293b 50%, #111827 75%);
            background-size: 200% 100%;
        }
        /* Card & Dropzone Animations */
        @keyframes subtlePulse {
            0%, 100% { border-color: #a5b4fc; box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.15); }
            50% { border-color: #6366f1; box-shadow: 0 0 0 6px rgba(99, 102, 241, 0.1); }
        }
        .dragover-active {
            border-color: #4f46e5 !important;
            background-color: #eef2ff !important;
            animation: subtlePulse 1.5s ease-in-out infinite;
        }

        /* =========================================================================
           Modern Micro-Interactions & Tactile Physics (Linear/macOS Grade)
           ========================================================================= */

        /* 1. Tactile Button & Pill Press Feedback */
        button:not(:disabled):active,
        a[role="button"]:active,
        .btn-tactile:active,
        .filter-pill:active,
        label[for="fileUploadInput"]:active {
            transform: scale(0.96) !important;
            transition: transform 0.08s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }

        /* 2. Fluid Floating Depth on Cards */
        .file-card, .folder-drop-zone {
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.22s ease, border-color 0.2s ease, background-color 0.2s ease !important;
            will-change: transform;
        }
        .file-card:hover, .folder-drop-zone:hover {
            transform: translateY(-3px) !important;
            box-shadow: 0 12px 24px -6px rgba(0, 0, 0, 0.08), 0 4px 8px -2px rgba(0, 0, 0, 0.04) !important;
        }
        html.dark .file-card:hover, html.dark .folder-drop-zone:hover {
            box-shadow: 0 14px 28px -6px rgba(0, 0, 0, 0.5), 0 4px 10px -2px rgba(0, 0, 0, 0.35) !important;
        }

        /* 3. Sub-icon Micro-Zoom inside Card */
        .file-card:hover .group-hover\:scale-105,
        .folder-drop-zone:hover .group-hover\:scale-105 {
            transform: scale(1.08) !important;
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }

        /* 4. Table List Row Interactive Hover Translation */
        .file-row {
            transition: background-color 0.15s ease, transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.18s ease !important;
        }
        .file-row:hover {
            transform: translateX(3px) !important;
            box-shadow: inset 3px 0 0 0 #6366f1 !important;
        }
        html.dark .file-row:hover {
            box-shadow: inset 3px 0 0 0 #818cf8 !important;
        }

        /* 5. Action Icons Hover Micro-Scale */
        .file-card button:hover, .file-card a:hover,
        .file-row button:hover, .file-row a:hover {
            transform: scale(1.15) !important;
            transition: transform 0.15s cubic-bezier(0.16, 1, 0.3, 1), color 0.15s ease !important;
        }
        .file-card button:active, .file-card a:active,
        .file-row button:active, .file-row a:active {
            transform: scale(0.90) !important;
        }

        /* 6. Context Menu & Dropdown Spring Glide */
        #userDropdownMenu, #fileContextMenu, .action-menu-dropdown {
            transform-origin: top right;
            animation: dropdownGlide 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes dropdownGlide {
            from {
                opacity: 0;
                transform: scale(0.93) translateY(-8px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        /* 7. Breathing Gentle Animation for Empty State Icons */
        @keyframes breatheGentle {
            0%, 100% {
                transform: translateY(0px) scale(1);
            }
            50% {
                transform: translateY(-5px) scale(1.04);
            }
        }
        .animate-breathe {
            animation: breatheGentle 3.5s ease-in-out infinite;
        }

        /* 8. Progress Bar Shimmer Light Beam */
        @keyframes lightBeam {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }
        .progress-shimmer {
            position: relative;
            overflow: hidden;
        }
        .progress-shimmer::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
            animation: lightBeam 2s infinite ease-in-out;
        }

        /* 9. Toast Notification Spring Easing */
        #appToast {
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease !important;
        }

        /* 10. Selected Card Glow Ring */
        .file-card.is-selected {
            border-color: #6366f1 !important;
            background-color: #eef2ff !important;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.4) !important;
        }
        html.dark .file-card.is-selected {
            border-color: #818cf8 !important;
            background-color: rgba(99, 102, 241, 0.2) !important;
            box-shadow: 0 0 0 2px rgba(129, 140, 248, 0.45) !important;
        }
    </style>
</head>
<body class="h-full text-slate-800 antialiased flex flex-col font-sans selection:bg-brand-500 selection:text-white">
    <!-- Top Progress Bar for Instant SPA Tab Navigation -->
    <div id="spaProgressBar" class="fixed top-0 left-0 h-0.5 bg-gradient-to-r from-brand-600 via-indigo-500 to-sky-400 z-[9999] transition-all duration-200 pointer-events-none opacity-0" style="width: 0%;"></div>
