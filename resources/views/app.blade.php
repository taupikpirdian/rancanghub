<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <style>
            #app-loading-screen {
                position: fixed;
                inset: 0;
                z-index: 99999;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 18px;
                background: #f2f6f9;
                color: #1e293b;
                font: 600 14px system-ui, sans-serif;
                transition: opacity 200ms ease;
            }

            html.dark #app-loading-screen {
                background: #1e2227;
                color: #f4f4f5;
            }

            #app-loading-screen.is-hidden {
                opacity: 0;
                pointer-events: none;
            }

            .app-loading-spinner {
                width: 42px;
                height: 42px;
                border: 4px solid #dcdcfb;
                border-top-color: #5548e8;
                border-radius: 50%;
                animation: app-loading-spin 800ms linear infinite;
            }

            html.dark .app-loading-spinner {
                border-color: #454362;
                border-top-color: #a9a3ff;
            }

            @keyframes app-loading-spin {
                to { transform: rotate(360deg); }
            }

            @media (prefers-reduced-motion: reduce) {
                .app-loading-spinner { animation: none; }
                #app-loading-screen { transition: none; }
            }
        </style>
        <script>
            (function() {
                try {
                    const theme = localStorage.getItem('farol_theme');
                    if (theme === 'dark') {
                        document.documentElement.setAttribute('data-theme', 'dark');
                        document.documentElement.setAttribute('sidebar-dark-light-data-theme', 'sidebar-dark');
                        document.documentElement.setAttribute('header-dark-light-data-theme', 'header-dark');
                        document.documentElement.setAttribute('footer-dark-light-data-theme', 'footer-dark');
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.setAttribute('data-theme', 'light');
                        document.documentElement.setAttribute('sidebar-dark-light-data-theme', 'sidebar-light');
                        document.documentElement.setAttribute('header-dark-light-data-theme', 'header-light');
                        document.documentElement.setAttribute('footer-dark-light-data-theme', 'footer-light');
                        document.documentElement.classList.remove('dark');
                    }
                } catch (e) {}
            })();
        </script>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-inertia::head />
    </head>
    <body class="bg-[#FDFDFC] text-[#1b1b18] dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
        <script>
            (function() {
                try {
                    const theme = localStorage.getItem('farol_theme');
                    if (theme === 'dark') {
                        document.body.setAttribute('data-theme', 'dark');
                        document.body.setAttribute('sidebar-dark-light-data-theme', 'sidebar-dark');
                        document.body.setAttribute('header-dark-light-data-theme', 'header-dark');
                        document.body.setAttribute('footer-dark-light-data-theme', 'footer-dark');
                    } else {
                        document.body.setAttribute('data-theme', 'light');
                        document.body.setAttribute('sidebar-dark-light-data-theme', 'sidebar-light');
                        document.body.setAttribute('header-dark-light-data-theme', 'header-light');
                        document.body.setAttribute('footer-dark-light-data-theme', 'footer-light');
                    }
                } catch (e) {}
            })();
        </script>
        @auth
            <div id="app-loading-screen" role="status" aria-live="polite">
                <span class="app-loading-spinner" aria-hidden="true"></span>
                <span>Memuat halaman...</span>
            </div>
        @endauth
        <x-inertia::app />
    </body>
</html>
