@php
    $waDigits = '6282255969313';
    try {
        $rawWa = \App\Models\Setting::get('admin_whatsapp', config('wo.admin_whatsapp', '6282255969313'));
        $digits = preg_replace('/\D/', '', (string) $rawWa);
        if (!empty($digits)) {
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            } elseif (!str_starts_with($digits, '62')) {
                $digits = '62' . $digits;
            }
            $waDigits = $digits;
        }
    } catch (\Throwable $e) {
        $fallback = preg_replace('/\D/', '', (string) config('wo.admin_whatsapp', '6282255969313'));
        if (!empty($fallback)) {
            $waDigits = str_starts_with($fallback, '0') ? '62' . substr($fallback, 1) : $fallback;
        }
    }

    $waDisplay = str_starts_with($waDigits, '62') ? '0' . substr($waDigits, 2) : $waDigits;
    $waDisplayFormatted = implode('-', str_split($waDisplay, 4));
    $waUrl = 'https://wa.me/' . $waDigits . '?text=' . rawurlencode(
        'Halo Admin NK Barokah, saya melihat website sedang dalam pemeliharaan. Saya ingin konsultasi mengenai sewa tenda / perlengkapan acara.'
    );
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0B0E0D">
    <title>Pemeliharaan Sistem — NK Barokah Tenda</title>

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --obsidian: #0B0E0D;
            --forest: #0F3D38;
            --emerald-glow: #34D399;
            --champagne: #E5D4B3;
            --ivory: #F9F8F6;
            --mist: rgba(249, 248, 246, 0.74);
            --muted: rgba(249, 248, 246, 0.46);
            --hairline: rgba(249, 248, 246, 0.13);
        }

        html, body {
            height: 100%;
            min-height: 100svh;
            background-color: var(--obsidian);
            color: var(--ivory);
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        body {
            position: relative;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
        }

        /* Full-Bleed Architectural Ballroom Backdrop */
        .backdrop {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .backdrop-img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 40%;
            opacity: 0.5;
            filter: saturate(0.9) contrast(1.06);
            transform: scale(1.05);
            animation: slowBreath 22s ease-in-out infinite alternate;
        }

        .backdrop-scrim {
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 72% 60% at 50% 42%, rgba(15, 61, 56, 0.28) 0%, rgba(11, 14, 13, 0.76) 66%, rgba(8, 10, 9, 0.95) 100%),
                linear-gradient(180deg, rgba(8, 10, 9, 0.76) 0%, rgba(8, 10, 9, 0.26) 44%, rgba(8, 10, 9, 0.9) 100%);
        }

        .shell {
            position: relative;
            z-index: 1;
            min-height: 100svh;
            width: 100%;
            max-width: 1240px;
            margin: 0 auto;
            padding: 1.35rem 1.35rem max(1.35rem, env(safe-area-inset-bottom));
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 2rem;
        }

        @media (min-width: 640px) {
            .shell {
                padding: 2rem 2.5rem;
            }
        }

        @media (min-width: 1024px) {
            .shell {
                padding: 2.5rem 3.5rem;
            }
        }

        /* Single-Row Minimal Header */
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: nowrap;
            animation: fadeDown 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
            color: var(--ivory);
            min-width: 0;
        }

        .brand-logo {
            height: 32px;
            width: auto;
            object-fit: contain;
            flex-shrink: 0;
        }

        .brand-text {
            min-width: 0;
        }

        .brand-name {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            line-height: 1.1;
            white-space: nowrap;
        }

        .brand-sub {
            display: block;
            font-size: 0.56rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--muted);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        @media (min-width: 640px) {
            .brand-logo { height: 38px; }
            .brand-name { font-size: 0.98rem; }
            .brand-sub { font-size: 0.62rem; letter-spacing: 0.16em; }
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.4rem 0.78rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid var(--hairline);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 0.11em;
            text-transform: uppercase;
            color: var(--ivory);
            white-space: nowrap;
            flex-shrink: 0;
        }

        @media (min-width: 640px) {
            .status-badge {
                padding: 0.48rem 1rem;
                font-size: 0.68rem;
                gap: 0.55rem;
            }
        }

        .status-label-full { display: none; }
        .status-label-short { display: inline; }

        @media (min-width: 480px) {
            .status-label-full { display: inline; }
            .status-label-short { display: none; }
        }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: var(--emerald-glow);
            box-shadow: 0 0 10px rgba(52, 211, 153, 0.85);
            position: relative;
            flex-shrink: 0;
        }

        .status-dot::after {
            content: "";
            position: absolute;
            inset: -4px;
            border-radius: 999px;
            border: 1.5px solid var(--emerald-glow);
            opacity: 0;
            animation: pulseRing 2.2s cubic-bezier(0.22, 1, 0.36, 1) infinite;
        }

        /* Center Editorial Hero */
        .hero {
            max-width: 720px;
            margin: auto 0;
            padding: 0.5rem 0;
            animation: fadeUp 0.8s cubic-bezier(0.22, 1, 0.36, 1) 0.08s both;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.66rem;
            font-weight: 600;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: var(--champagne);
            margin-bottom: 1.1rem;
        }

        .eyebrow::before {
            content: "";
            width: 26px;
            height: 1px;
            background: rgba(229, 212, 179, 0.55);
        }

        h1 {
            font-family: "Cormorant Garamond", Georgia, "Times New Roman", serif;
            font-size: clamp(2.35rem, 6.4vw, 4.75rem);
            font-weight: 400;
            line-height: 1.05;
            letter-spacing: -0.02em;
            color: var(--ivory);
            text-wrap: balance;
            margin-bottom: 1.25rem;
        }

        h1 em {
            font-style: italic;
            font-weight: 500;
            color: var(--champagne);
        }

        .lead {
            font-size: clamp(0.88rem, 1.45vw, 1.02rem);
            line-height: 1.72;
            color: var(--mist);
            max-width: 48ch;
            margin-bottom: 2rem;
        }

        /* Actions */
        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            min-height: 48px;
            padding: 0.82rem 1.65rem;
            border-radius: 999px;
            font-family: inherit;
            font-size: 0.83rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: transform 0.18s ease, background-color 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .btn:focus-visible {
            outline: 2.5px solid var(--champagne);
            outline-offset: 3px;
        }

        .btn:active {
            transform: scale(0.98);
        }

        .btn-primary {
            background: var(--ivory);
            color: #0D1614;
            border: 1px solid var(--ivory);
            box-shadow: 0 14px 34px -12px rgba(0, 0, 0, 0.65);
        }

        .btn-primary:hover {
            background: #FFFFFF;
            box-shadow: 0 18px 40px -10px rgba(229, 212, 179, 0.28);
            transform: translateY(-1px);
        }

        .btn-ghost {
            background: rgba(255, 255, 255, 0.05);
            color: var(--ivory);
            border: 1px solid rgba(249, 248, 246, 0.22);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(249, 248, 246, 0.4);
            transform: translateY(-1px);
        }

        @media (max-width: 480px) {
            .actions {
                flex-direction: column;
                align-items: stretch;
            }
            .btn {
                width: 100%;
            }
        }

        /* Clean Balanced Bottom Hairline Footer */
        .bottombar {
            padding-top: 1.25rem;
            border-top: 1px solid var(--hairline);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.9rem;
            font-size: 0.76rem;
            color: var(--muted);
            animation: fadeUp 0.8s cubic-bezier(0.22, 1, 0.36, 1) 0.16s both;
        }

        @media (min-width: 768px) {
            .bottombar {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }

        .contacts {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        @media (min-width: 768px) {
            .contacts {
                justify-content: flex-start;
                gap: 0.65rem;
            }
        }

        .contact-pill {
            color: var(--mist);
            text-decoration: none;
            font-weight: 500;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.44rem 0.82rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid rgba(249, 248, 246, 0.12);
            transition: color 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
        }

        .contact-pill:hover {
            color: var(--ivory);
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(229, 212, 179, 0.35);
        }

        .contact-pill:focus-visible {
            outline: 2px solid var(--champagne);
            outline-offset: 2px;
        }

        .label-desktop { display: none; }
        .label-mobile { display: inline; }

        @media (min-width: 640px) {
            .label-desktop { display: inline; }
            .label-mobile { display: none; }
        }

        .meta-right {
            font-size: 0.66rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--muted);
            white-space: nowrap;
            text-align: center;
        }

        @keyframes slowBreath {
            0% { transform: scale(1.05); }
            100% { transform: scale(1.0); }
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeDown {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulseRing {
            0% { opacity: 0.7; transform: scale(0.85); }
            100% { opacity: 0; transform: scale(2.2); }
        }

        @media (prefers-reduced-motion: reduce) {
            .backdrop-img, .topbar, .hero, .bottombar, .status-dot::after {
                animation: none;
            }
            .backdrop-img {
                transform: none;
            }
            .btn {
                transition: none;
            }
        }
    </style>
</head>
<body>
    <div class="backdrop" aria-hidden="true">
        <img id="backdrop-photo" src="{{ asset('images/landing/hero-ballroom-dark.webp') }}" alt="" class="backdrop-img">
        <div class="backdrop-scrim"></div>
    </div>

    <div class="shell">
        <header class="topbar">
            <div class="brand">
                <img id="brand-logo" src="{{ asset('images/logo.png') }}" alt="Logo NK Barokah" class="brand-logo">
                <div class="brand-text">
                    <span class="brand-name">NK Barokah</span>
                    <span class="brand-sub">Tenda &amp; Alat Pesta</span>
                </div>
            </div>

            <div class="status-badge" role="status" aria-live="polite">
                <span class="status-dot" aria-hidden="true"></span>
                <span class="status-label-full">Pemeliharaan Sistem</span>
                <span class="status-label-short">Maintenance</span>
            </div>
        </header>

        <main class="hero" aria-labelledby="maintenance-title">
            <p class="eyebrow">Slawi, Tegal · Segera Kembali</p>

            <h1 id="maintenance-title">
                Kami Sedang Menyempurnakan <em>Layanan</em> Kami.
            </h1>

            <p class="lead">
                Website NK Barokah sedang menjalani pembaruan singkat. Seluruh jadwal &amp; reservasi Anda tetap aman — untuk konsultasi atau cek tanggal, hubungi tim kami langsung via WhatsApp.
            </p>

            <div class="actions">
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" style="color: #0F3D38;" aria-hidden="true">
                        <path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/>
                    </svg>
                    <span>Konsultasi via WhatsApp</span>
                </a>

                <button type="button" id="reload-page-btn" class="btn btn-ghost">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="23 4 23 10 17 10"/>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                    </svg>
                    <span>Muat Ulang Halaman</span>
                </button>
            </div>
        </main>

        <footer class="bottombar">
            <div class="contacts">
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="contact-pill" aria-label="WhatsApp {{ $waDisplayFormatted }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="color: #25D366;" aria-hidden="true">
                        <path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/>
                    </svg>
                    <span class="label-mobile">WhatsApp</span>
                    <span class="label-desktop">{{ $waDisplayFormatted }}</span>
                </a>
                <a href="https://instagram.com/nkbarokah" target="_blank" rel="noopener noreferrer" class="contact-pill" aria-label="Instagram @nkbarokah">
                    <svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true">
                        <defs>
                            <linearGradient id="ig-brand-grad" x1="0%" y1="100%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#FD5949"/>
                                <stop offset="45%" stop-color="#D6249F"/>
                                <stop offset="100%" stop-color="#285AEB"/>
                            </linearGradient>
                        </defs>
                        <path fill="url(#ig-brand-grad)" d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069ZM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0Zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324ZM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881Z"/>
                    </svg>
                    <span>@nkbarokah</span>
                </a>
                <a href="mailto:nkbarokah@gmail.com" class="contact-pill" aria-label="Email nkbarokah@gmail.com">
                    <svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M2 18.5V7.5l4 3V20H3.5A1.5 1.5 0 0 1 2 18.5Z"/>
                        <path fill="#34A853" d="M18 20v-9.5l4-3v11A1.5 1.5 0 0 1 20.5 20H18Z"/>
                        <path fill="#EA4335" d="M6 10.5V5l6 4.5L18 5v5.5L12 15l-6-4.5Z"/>
                        <path fill="#C5221F" d="M2 7.5V6a2 2 0 0 1 3.2-1.6L6 5v5.5l-4-3Z"/>
                        <path fill="#FBBC04" d="M18 10.5V5l.8-.6A2 2 0 0 1 22 6v1.5l-4 3Z"/>
                    </svg>
                    <span class="label-mobile">Email</span>
                    <span class="label-desktop">nkbarokah@gmail.com</span>
                </a>
            </div>
            <div class="meta-right">Slawi Kulon, Tegal · HTTP 503</div>
        </footer>
    </div>

    <script>
        (function () {
            var logo = document.getElementById('brand-logo');
            if (logo) {
                logo.addEventListener('error', function () {
                    logo.style.display = 'none';
                });
            }
            var photo = document.getElementById('backdrop-photo');
            if (photo) {
                photo.addEventListener('error', function () {
                    photo.style.display = 'none';
                });
            }
            var btn = document.getElementById('reload-page-btn');
            if (btn) {
                btn.addEventListener('click', function () {
                    window.location.reload();
                });
            }
        })();
    </script>
</body>
</html>
