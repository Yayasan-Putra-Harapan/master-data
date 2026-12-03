<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>{{ $config->get('ui.title') ?? config('app.name') . ' - API Docs' }}</title>
    <link rel="icon" type="image/jpeg" href="/logo-yayasan.jpg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    @include('scramble::dev-tools', ['renderer' => 'scalar'])

    <style>
        :root {
            --brand-primary: #0095da;
            --brand-deep: #0077b6;
            --brand-soft: #e6f5fc;
            --brand-navy: #0f2d4a;
            --header-height: 56px;
            --scalar-custom-header-height: 56px;
            --scalar-font: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --scalar-font-code: 'Geist Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        }

        /* Light Mode Scalar Theme Overrides */
        .light-mode {
            --scalar-color-1: #0f172a;
            --scalar-color-2: #475569;
            --scalar-color-3: #64748b;
            --scalar-color-accent: #0095da;
            --scalar-background-1: #ffffff;
            --scalar-background-2: #f8fafc;
            --scalar-background-3: #f1f5f9;
            --scalar-background-accent: #e6f5fc;
            --scalar-border-color: #e2e8f0;
            --scalar-button-1: #0095da;
            --scalar-button-1-color: #ffffff;
            --scalar-button-1-hover: #0077b6;
            --scalar-sidebar-background-1: #fafafa;
            --scalar-sidebar-item-hover-color: #0077b6;
            --scalar-sidebar-item-hover-background: #e6f5fc;
            --scalar-sidebar-item-active-background: #e6f5fc;
            --scalar-sidebar-color-active: #0077b6;
            --scalar-sidebar-border-color: #e2e8f0;
        }

        /* Dark Mode Scalar Theme Overrides */
        .dark-mode {
            --scalar-color-1: #f8fafc;
            --scalar-color-2: #cbd5e1;
            --scalar-color-3: #94a3b8;
            --scalar-color-accent: #38bdf8;
            --scalar-background-1: #171717;
            --scalar-background-2: #1f1f1f;
            --scalar-background-3: #262626;
            --scalar-background-accent: rgba(56, 189, 248, 0.14);
            --scalar-border-color: rgba(255, 255, 255, 0.1);
            --scalar-button-1: #38bdf8;
            --scalar-button-1-color: #0f2d4a;
            --scalar-button-1-hover: #7dd3fc;
            --scalar-sidebar-background-1: #171717;
            --scalar-sidebar-item-hover-color: #7dd3fc;
            --scalar-sidebar-item-hover-background: rgba(56, 189, 248, 0.12);
            --scalar-sidebar-item-active-background: rgba(56, 189, 248, 0.16);
            --scalar-sidebar-color-active: #38bdf8;
            --scalar-sidebar-border-color: rgba(255, 255, 255, 0.1);
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            font-family: var(--scalar-font);
            background-color: var(--scalar-background-1, #ffffff);
            color: var(--scalar-color-1, #0f172a);
        }

        .ph-topbar {
            position: sticky;
            top: 0;
            z-index: 60;
            height: var(--header-height);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 0 20px;
            border-bottom: 1px solid #e2e8f0;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
        }

        html.dark .ph-topbar {
            border-bottom-color: rgba(255, 255, 255, 0.1);
            background: rgba(23, 23, 23, 0.9);
        }

        .ph-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            text-decoration: none;
            color: inherit;
        }

        .ph-logo-box {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border-radius: 9px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            padding: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .ph-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .ph-brand-text {
            min-width: 0;
        }

        .ph-brand-title-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .ph-brand-title {
            font-size: 14px;
            font-weight: 600;
            letter-spacing: -0.01em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .ph-version-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 1px 8px;
            border-radius: 999px;
            background: #e6f5fc;
            color: #0077b6;
            border: 1px solid rgba(0, 149, 218, 0.25);
            white-space: nowrap;
        }

        html.dark .ph-version-badge {
            background: rgba(56, 189, 248, 0.16);
            color: #7dd3fc;
            border-color: rgba(56, 189, 248, 0.3);
        }

        .ph-brand-sub {
            font-size: 11px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        html.dark .ph-brand-sub {
            color: #94a3b8;
        }

        .ph-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .ph-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 32px;
            padding: 0 12px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #0f172a;
            white-space: nowrap;
        }

        .ph-btn:hover {
            background: #f1f5f9;
        }

        html.dark .ph-btn {
            border-color: rgba(255, 255, 255, 0.12);
            background: #262626;
            color: #f8fafc;
        }

        html.dark .ph-btn:hover {
            background: #333333;
        }

        .ph-btn-primary {
            background: #0095da;
            border-color: #0095da;
            color: #ffffff;
        }

        .ph-btn-primary:hover {
            background: #0077b6;
            border-color: #0077b6;
        }

        html.dark .ph-btn-primary {
            background: #38bdf8;
            border-color: #38bdf8;
            color: #0f2d4a;
        }

        html.dark .ph-btn-primary:hover {
            background: #7dd3fc;
            border-color: #7dd3fc;
        }

        .ph-btn-icon {
            width: 32px;
            padding: 0;
            justify-content: center;
        }

        @media (max-width: 640px) {
            .ph-topbar {
                padding: 0 12px;
            }
            .ph-brand-sub,
            .ph-hide-mobile {
                display: none;
            }
        }
    </style>
</head>
<body>
@php
    $portalHome = auth()->check() ? route(auth()->user()->homeRouteName()) : route('login');
    $canManageTokens = auth()->check() && auth()->user()->canAccessBackoffice();
    $apiVersion = $config->get('info.version', '1.0.0');
@endphp

<header class="ph-topbar">
    <a href="{{ $portalHome }}" class="ph-brand">
        <div class="ph-logo-box">
            <img src="/logo-yayasan.jpg" alt="Logo Yayasan Putra Harapan">
        </div>
        <div class="ph-brand-text">
            <div class="ph-brand-title-row">
                <span class="ph-brand-title">REST API Docs</span>
                <span class="ph-version-badge">v{{ $apiVersion }}</span>
            </div>
            <div class="ph-brand-sub">Yayasan Pendidikan Putra Harapan — Master Data Gateway</div>
        </div>
    </a>

    <div class="ph-actions">
        @if ($canManageTokens)
            <a href="{{ route('api-tokens.index') }}" class="ph-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/></svg>
                <span class="ph-hide-mobile">Kelola API Token</span>
            </a>
        @endif

        <a href="{{ $portalHome }}" class="ph-btn ph-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            <span>Kembali ke Portal</span>
        </a>

        <button type="button" id="ph-theme-toggle" class="ph-btn ph-btn-icon" title="Ubah Mode Terang/Gelap" aria-label="Toggle theme">
            <svg id="ph-icon-sun" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
            <svg id="ph-icon-moon" style="display:none" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </button>
    </div>
</header>

<div id="app"></div>

<script src="{{ $config->renderer()->get('cdn', 'https://cdn.jsdelivr.net/npm/@scalar/api-reference') }}"></script>

<script>
    const THEME_STORAGE_KEY = 'vite-ui-theme';

    function resolveIsDark() {
        const stored = localStorage.getItem(THEME_STORAGE_KEY);
        if (stored === 'dark') return true;
        if (stored === 'light') return false;
        return window.matchMedia('(prefers-color-scheme: dark)').matches;
    }

    function applyThemeClasses(isDark) {
        document.documentElement.classList.toggle('dark', isDark);
        document.body.classList.toggle('dark-mode', isDark);
        document.body.classList.toggle('light-mode', !isDark);

        const sunIcon = document.getElementById('ph-icon-sun');
        const moonIcon = document.getElementById('ph-icon-moon');
        if (sunIcon && moonIcon) {
            sunIcon.style.display = isDark ? 'none' : 'block';
            moonIcon.style.display = isDark ? 'block' : 'none';
        }
    }

    const initialDark = resolveIsDark();
    applyThemeClasses(initialDark);

    const CSRF_TOKEN_COOKIE_KEY = 'XSRF-TOKEN';
    const CSRF_TOKEN_HEADER_KEY = 'X-XSRF-TOKEN';
    const getCookieValue = (key) => {
        const cookie = document.cookie.split(';').find((c) => c.trim().startsWith(key + '='));
        return cookie ? cookie.split('=').slice(1).join('=') : undefined;
    };

    const scalarConfig = {
        content: @json($spec),
        ...@json($config->renderer()->all(except: ['cdn', 'credentials'])),
        darkMode: initialDark,
        onBeforeRequest: ({ requestBuilder }) => {
            const csrf = getCookieValue(CSRF_TOKEN_COOKIE_KEY);
            if (csrf) {
                requestBuilder.headers.set(CSRF_TOKEN_HEADER_KEY, decodeURIComponent(csrf));
            }
        },
        customFetch: (input, init) => {
            const rawUrl = typeof input === 'string'
                ? input
                : (input instanceof URL ? input.href : input?.url);
            let targetInput = input;

            if (rawUrl && rawUrl.startsWith('https://proxy.scalar.com/')) {
                const proxied = new URL(rawUrl).searchParams.get('scalar_url');
                if (proxied) {
                    const proxiedUrl = new URL(proxied, window.location.origin);
                    if (proxiedUrl.origin === window.location.origin) {
                        targetInput = input instanceof Request ? new Request(proxiedUrl.href, input) : proxiedUrl.href;
                    }
                }
            }

            const targetUrlString = typeof targetInput === 'string'
                ? targetInput
                : (targetInput instanceof URL ? targetInput.href : targetInput?.url);
            const resolvedUrl = targetUrlString
                ? new URL(targetUrlString, window.location.origin)
                : null;
            const isSameOrigin = resolvedUrl ? resolvedUrl.origin === window.location.origin : true;
            const credentials = isSameOrigin
                ? @json($config->renderer()->get('credentials', 'include'))
                : 'omit';

            return window.fetch(targetInput, { ...init, credentials });
        },
    };

    const apiRef = Scalar.createApiReference('#app', scalarConfig);

    document.getElementById('ph-theme-toggle')?.addEventListener('click', () => {
        const nextDark = !document.documentElement.classList.contains('dark');
        localStorage.setItem(THEME_STORAGE_KEY, nextDark ? 'dark' : 'light');
        applyThemeClasses(nextDark);
        if (apiRef && typeof apiRef.updateConfiguration === 'function') {
            apiRef.updateConfiguration({ darkMode: nextDark });
        }
    });
</script>
</body>
</html>
