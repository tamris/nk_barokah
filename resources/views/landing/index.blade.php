<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>NK Barokah — Sewa Tenda Dekorasi &amp; Alat Pesta Slawi, Tegal</title>
    <meta name="description" content="Sewa tenda VVIP, pelaminan modern 6M–8M, kursi Futura, panggung, dan alat prasmanan lengkap di Slawi, Tegal, Brebes & Pemalang. Rapi sejak H-2, survey gratis.">

    <!-- Open Graph / WhatsApp Link Preview -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="NK Barokah — Sewa Tenda Dekorasi &amp; Pelaminan Slawi, Tegal">
    <meta property="og:description" content="Tenda bersih, terpasang rapi sejak H-2 untuk pernikahan, lamaran, khitanan, hingga acara instansi di Slawi & Tegal.">
    <meta property="og:image" content="{{ asset('images/landing/hero-ballroom-dark.webp') }}">
    <meta property="og:url" content="{{ url('/') }}">

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Typography: Cormorant Garamond + Plus Jakarta Sans + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,400;1,500&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        display: ['"Cormorant Garamond"', 'Georgia', 'serif'],
                        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                    },
                    colors: {
                        'stone-bg': '#F9F8F6',
                        charcoal: '#111312',
                        forest: '#0F3D38',
                        ink: '#171918',
                        graphite: '#5E625F',
                        hairline: '#E6E3DD',
                    }
                }
            }
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }
        * { -webkit-tap-highlight-color: transparent; }

        html {
            scroll-padding-top: 5.25rem;
        }

        .pb-safe {
            padding-bottom: max(0.85rem, env(safe-area-inset-bottom));
        }

        /* Native <dialog> Lightbox (Modern Web Guidance) */
        dialog:modal {
            overscroll-behavior: contain;
        }
        dialog::backdrop {
            background: rgba(17, 19, 18, 0.9);
            backdrop-filter: blur(12px);
            overflow: hidden;
            overscroll-behavior: contain;
        }
        dialog[open] {
            display: flex;
        }

        /* Hero Load-In Masked Reveal */
        @keyframes hero-mask-rise {
            0% {
                opacity: 0;
                transform: translateY(28px);
                clip-path: inset(0 0 100% 0);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
                clip-path: inset(0 0 0% 0);
            }
        }
        @keyframes hero-fade-rise {
            0% { opacity: 0; transform: translateY(18px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        @keyframes scroll-cue-pulse {
            0% { transform: scaleY(0); transform-origin: top; opacity: 0; }
            45% { transform: scaleY(1); transform-origin: top; opacity: 1; }
            55% { transform: scaleY(1); transform-origin: bottom; opacity: 1; }
            100% { transform: scaleY(0); transform-origin: bottom; opacity: 0; }
        }

        @media (prefers-reduced-motion: no-preference) {
            .hero-mask-1 { animation: hero-mask-rise 900ms cubic-bezier(0.22, 1, 0.36, 1) 80ms both; }
            .hero-mask-2 { animation: hero-mask-rise 1000ms cubic-bezier(0.22, 1, 0.36, 1) 200ms both; }
            .hero-mask-3 { animation: hero-fade-rise 850ms cubic-bezier(0.22, 1, 0.36, 1) 360ms both; }
            .hero-mask-4 { animation: hero-fade-rise 850ms cubic-bezier(0.22, 1, 0.36, 1) 480ms both; }
            .scroll-cue-line { animation: scroll-cue-pulse 2.2s cubic-bezier(0.65, 0, 0.35, 1) infinite; }

            /* Native CSS Scroll-Progress Hairline Bar */
            @supports (animation-timeline: scroll()) {
                @keyframes grow-scroll-progress {
                    from { transform: scaleX(0); }
                    to { transform: scaleX(1); }
                }
                #scrollProgress {
                    transform-origin: 0 50%;
                    animation: grow-scroll-progress auto linear;
                    animation-timeline: scroll(root block);
                }
            }

            /* Native CSS View-Timeline Scroll Effects */
            @supports ((animation-timeline: view()) and (animation-range: entry)) {
                /* Hero Exit Parallax */
                #heroStage {
                    view-timeline: --hero-stage block;
                }
                @keyframes hero-bg-parallax {
                    from { transform: translate3d(0, 0%, 0) scale(1.01); }
                    to { transform: translate3d(0, 14%, 0) scale(1.1); }
                }
                @keyframes hero-copy-parallax {
                    from { transform: translate3d(0, 0px, 0); opacity: 1; }
                    to { transform: translate3d(0, -48px, 0); opacity: 0.25; }
                }
                .hero-parallax-bg {
                    animation: hero-bg-parallax linear both;
                    animation-timeline: --hero-stage;
                    animation-range: exit-crossing 0% exit 100%;
                }
                .hero-parallax-copy {
                    animation: hero-copy-parallax linear both;
                    animation-timeline: --hero-stage;
                    animation-range: exit-crossing 0% exit 90%;
                }

                /* Silky GPU-Only About Portrait Unveil (Zero clip-path repaint) */
                @keyframes curtain-unveil {
                    from {
                        opacity: 0.2;
                        transform: translate3d(0, 28px, 0) scale(0.97);
                    }
                    to {
                        opacity: 1;
                        transform: translate3d(0, 0, 0) scale(1);
                    }
                }
                @keyframes curtain-img-settle {
                    from { transform: scale(1.08); }
                    to { transform: scale(1); }
                }
                .curtain-reveal {
                    animation: curtain-unveil linear both;
                    animation-timeline: view(block);
                    animation-range: entry 0% entry 50%;
                }
                .curtain-img {
                    animation: curtain-img-settle linear both;
                    animation-timeline: view(block);
                    animation-range: entry 0% cover 50%;
                }
            }

            /* Pure GPU 60-120fps Gallery Staggered Entrance (transform + opacity only, zero lag) */
            .js-reveal-ready .gallery-reveal {
                opacity: 0;
                transform: translate3d(0, 28px, 0) scale(0.985);
                transition:
                    opacity 620ms cubic-bezier(0.22, 1, 0.36, 1) var(--gal-delay, 0ms),
                    transform 680ms cubic-bezier(0.22, 1, 0.36, 1) var(--gal-delay, 0ms);
            }
            .js-reveal-ready .gallery-reveal.is-visible {
                opacity: 1;
                transform: translate3d(0, 0, 0) scale(1);
            }
            .js-reveal-ready .gallery-reveal .gallery-reveal-img {
                transform: scale(1.07);
                transition: transform 820ms cubic-bezier(0.22, 1, 0.36, 1) var(--gal-delay, 0ms);
            }
            .js-reveal-ready .gallery-reveal.is-visible .gallery-reveal-img {
                transform: scale(1);
            }
            .js-reveal-ready .gallery-reveal.is-visible:hover .gallery-reveal-img {
                transform: scale(1.045);
                transition-delay: 0ms;
                transition-duration: 550ms;
            }
            .js-reveal-ready .gallery-reveal .gallery-reveal-caption {
                opacity: 0;
                transform: translate3d(0, 10px, 0);
                transition:
                    opacity 520ms cubic-bezier(0.22, 1, 0.36, 1) calc(var(--gal-delay, 0ms) + 120ms),
                    transform 560ms cubic-bezier(0.22, 1, 0.36, 1) calc(var(--gal-delay, 0ms) + 120ms);
            }
            .js-reveal-ready .gallery-reveal.is-visible .gallery-reveal-caption {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }

            /* Calm Staggered Typography & Card Reveals */
            .js-reveal-ready .reveal-up {
                opacity: 0;
                transform: translate3d(0, 24px, 0);
                transition: opacity 720ms cubic-bezier(0.22, 1, 0.36, 1) var(--reveal-delay, 0ms),
                            transform 720ms cubic-bezier(0.22, 1, 0.36, 1) var(--reveal-delay, 0ms);
            }
            .js-reveal-ready .reveal-up.is-visible {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .scroll-cue-line,
            .hero-mask-1, .hero-mask-2, .hero-mask-3, .hero-mask-4,
            .hero-parallax-bg, .hero-parallax-copy,
            .curtain-reveal, .curtain-img,
            .gallery-reveal, .gallery-reveal-img, .gallery-reveal-caption {
                animation: none !important;
                transition: none !important;
                opacity: 1 !important;
                transform: none !important;
                clip-path: none !important;
            }
        }
    </style>
</head>
<body class="bg-stone-bg text-ink font-sans antialiased selection:bg-forest/15 selection:text-ink"
      x-data="nkLanding({{ Js::from($galleryItems) }}, {{ Js::from(collect($storyChapters)->map(fn($c) => ['title' => $c['title']])->values()) }})"
      @scroll.window.passive="handleScroll()">

    <!-- SUBTLE HAIRLINE SCROLL-PROGRESS BAR -->
    <div id="scrollProgress"
         class="fixed top-0 left-0 right-0 h-[2px] bg-forest z-50 pointer-events-none origin-left"></div>

    <!-- ===================================================================== -->
    <!-- MINIMAL ARCHITECTURAL NAVIGATION BAR                                  -->
    <!-- ===================================================================== -->
    <header class="fixed top-0 inset-x-0 z-40 transition-all duration-500"
            :class="scrolled
                ? 'bg-white/95 backdrop-blur-xl border-b border-hairline shadow-[0_6px_24px_-16px_rgba(17,19,18,0.16)] py-3.5'
                : 'bg-gradient-to-b from-charcoal/70 to-transparent py-5'">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10 flex items-center justify-between gap-4">

            <!-- Brand Identity -->
            <a href="#top" class="flex items-center gap-2.5 shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="NK Barokah" width="36" height="36"
                     class="h-8 sm:h-9 w-auto object-contain">
                <span class="font-display text-xl sm:text-2xl font-medium tracking-wide transition-colors"
                      :class="scrolled ? 'text-ink' : 'text-white'">NK Barokah</span>
            </a>

            <!-- Desktop Navigation Links (Clean 4 Links Only) -->
            <nav class="hidden md:flex items-center gap-9 text-xs font-medium tracking-wide" aria-label="Navigasi utama">
                <a href="#tentang" class="transition-colors" :class="scrolled ? 'text-graphite hover:text-ink' : 'text-white/80 hover:text-white'">Tentang</a>
                <a href="#layanan" class="transition-colors" :class="scrolled ? 'text-graphite hover:text-ink' : 'text-white/80 hover:text-white'">Layanan</a>
                <a href="#galeri" class="transition-colors" :class="scrolled ? 'text-graphite hover:text-ink' : 'text-white/80 hover:text-white'">Galeri</a>
                <a href="#paket" class="transition-colors" :class="scrolled ? 'text-graphite hover:text-ink' : 'text-white/80 hover:text-white'">Paket</a>
            </nav>

            <!-- Single Calm WhatsApp CTA + Mobile Menu -->
            <div class="flex items-center gap-2.5">
                <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 sm:px-5 py-2.5 rounded-full text-xs font-semibold tracking-wide transition-all duration-300 inline-flex items-center gap-2 shrink-0"
                   :class="scrolled
                       ? 'bg-forest hover:bg-charcoal text-white'
                       : 'bg-white hover:bg-stone-bg text-charcoal'">
                    <svg class="w-4 h-4 shrink-0" :class="scrolled ? 'text-white' : 'text-forest'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/></svg>
                    <span>Cek Jadwal</span>
                </a>

                <button type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        :aria-expanded="mobileMenuOpen"
                        aria-label="Buka menu navigasi"
                        class="md:hidden w-9 h-9 rounded-full flex items-center justify-center transition-colors cursor-pointer"
                        :class="scrolled ? 'text-ink bg-stone-bg' : 'text-white bg-white/15 backdrop-blur-md'">
                    <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <!-- Minimal Mobile Menu -->
        <div x-show="mobileMenuOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             @click.away="mobileMenuOpen = false"
             class="md:hidden mx-4 mt-3 rounded-2xl bg-white border border-hairline p-4 shadow-xl text-ink">
            <nav class="flex flex-col space-y-1 text-sm font-medium" aria-label="Navigasi mobile">
                <a href="#tentang" @click="mobileMenuOpen = false" class="px-4 py-2.5 rounded-xl hover:bg-stone-bg transition">Tentang</a>
                <a href="#layanan" @click="mobileMenuOpen = false" class="px-4 py-2.5 rounded-xl hover:bg-stone-bg transition">Layanan</a>
                <a href="#galeri" @click="mobileMenuOpen = false" class="px-4 py-2.5 rounded-xl hover:bg-stone-bg transition">Galeri Karya</a>
                <a href="#paket" @click="mobileMenuOpen = false" class="px-4 py-2.5 rounded-xl hover:bg-stone-bg transition">Pilihan Paket</a>
                <a href="#kontak" @click="mobileMenuOpen = false" class="px-4 py-2.5 rounded-xl hover:bg-stone-bg transition">Kontak</a>
            </nav>
        </div>
    </header>

    <main id="top">
        <!-- ================================================================= -->
        <!-- SECTION 1: HERO — QUIET-LUXURY FULL-VIEWPORT PARALLAX STAGE       -->
        <!-- ================================================================= -->
        <section id="heroStage" class="relative min-h-[96svh] lg:min-h-[100svh] bg-charcoal text-white flex flex-col justify-end overflow-clip">

            <!-- Full-Bleed Hero Photography with Smooth Scroll Parallax -->
            <div class="absolute inset-0 overflow-hidden">
                <img src="{{ asset('images/landing/hero-ballroom-dark.webp') }}"
                     alt="Tenda Ballroom Hitam VVIP Benang dan chandelier kristal karya NK Barokah"
                     fetchpriority="high"
                     width="1536" height="1024"
                     class="hero-parallax-bg w-full h-full object-cover object-center will-change-transform">
                <div class="absolute inset-0 bg-gradient-to-t from-charcoal via-charcoal/40 to-charcoal/45"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-charcoal/80 via-charcoal/25 to-transparent"></div>
            </div>

            <!-- Editorial Bottom-Anchored Composition (Leaves Photo Breathing Room Above) -->
            <div class="hero-parallax-copy relative z-10 max-w-7xl mx-auto w-full px-5 sm:px-8 lg:px-10 pb-14 sm:pb-20 pt-32 flex items-end justify-between gap-8">
                <div class="max-w-2xl space-y-5 sm:space-y-6">
                    <p class="hero-mask-1 text-[11px] font-semibold uppercase tracking-[0.26em] text-white/75">
                        Slawi · Tegal · Brebes · Pemalang
                    </p>

                    <h1 class="font-display text-[3.1rem] sm:text-6xl lg:text-[4.9rem] font-medium text-white leading-[1.01] tracking-tight">
                        <span class="block hero-mask-1">Tenda Mewah untuk</span>
                        <span class="block italic text-white/90 mt-1 hero-mask-2">Hari Bahagia Anda</span>
                    </h1>

                    <p class="hero-mask-3 text-sm sm:text-base text-white/80 leading-[1.8] max-w-lg font-normal">
                        Dari plafon VVIP ombak sampai pelaminan 8 meter — kain bersih, terpasang rapi sejak H-2, dan bikin tamu nyaman sepanjang acara.
                    </p>

                    <div class="hero-mask-4 flex flex-wrap items-center gap-4 pt-2">
                        <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener noreferrer"
                           class="px-7 py-3.5 rounded-full bg-white hover:bg-stone-bg text-charcoal font-semibold text-xs sm:text-sm tracking-wide transition-all duration-300 inline-flex items-center gap-2.5 active:scale-[0.98]">
                            <svg class="w-4 h-4 text-forest shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/></svg>
                            <span>Cek Tanggal Kosong</span>
                        </a>

                        <a href="#galeri"
                           class="px-5 py-3.5 rounded-full text-white/85 hover:text-white text-xs sm:text-sm font-medium tracking-wide transition inline-flex items-center gap-2">
                            <span>Lihat Hasil Pemasangan</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 9l-7 7-7-7"/></svg>
                        </a>
                    </div>
                </div>

                <!-- Minimal Vertical Scroll Cue (Desktop) -->
                <a href="#tentang" aria-label="Gulir ke bawah"
                   class="hidden lg:flex flex-col items-center gap-3 pb-1 text-white/60 hover:text-white transition shrink-0">
                    <span class="text-[10px] font-medium uppercase tracking-[0.26em] [writing-mode:vertical-rl]">Scroll</span>
                    <span class="w-px h-14 bg-white/20 relative overflow-hidden">
                        <span class="scroll-cue-line absolute inset-0 bg-white"></span>
                    </span>
                </a>
            </div>
        </section>

        @include('landing.partials.about-and-services')
        @include('landing.partials.gallery')
        @include('landing.partials.packages-and-addons')
        @include('landing.partials.process-faq-footer')
    </main>

    <!-- ===================================================================== -->
    <!-- NATIVE <dialog> GALLERY LIGHTBOX (MODERN WEB GUIDANCE COMPLIANT)      -->
    <!-- ===================================================================== -->
    <dialog id="galleryLightbox"
            closedby="any"
            aria-labelledby="lightboxTitle"
            @keydown.arrow-right.prevent="nextPhoto()"
            @keydown.arrow-left.prevent="prevPhoto()"
            class="m-auto w-[min(94vw,1060px)] max-h-[92svh] p-0 bg-transparent border-0 outline-none flex-col items-center justify-center">
        <div class="w-full bg-charcoal border border-white/10 rounded-3xl overflow-hidden shadow-2xl text-white flex flex-col">
            <div class="px-5 sm:px-6 py-4 border-b border-white/10 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <span class="text-[10px] font-semibold uppercase tracking-[0.2em] text-white/55 block"
                          x-text="activePhoto ? activePhoto.tag : ''"></span>
                    <h1 id="lightboxTitle" class="font-display text-xl sm:text-2xl font-medium text-white truncate mt-0.5"
                        x-text="activePhoto ? activePhoto.title : ''"></h1>
                </div>
                <form method="dialog" class="shrink-0">
                    <button type="submit"
                            autofocus
                            aria-label="Tutup galeri"
                            class="w-9 h-9 rounded-full bg-white/10 hover:bg-white hover:text-charcoal text-white flex items-center justify-center transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </form>
            </div>

            <div class="relative bg-black/50 flex items-center justify-center min-h-[260px] sm:min-h-[420px] max-h-[66svh] overflow-hidden">
                <template x-if="activePhoto">
                    <img :src="activePhoto.src"
                         :alt="activePhoto.title"
                         class="max-h-[66svh] w-full object-contain">
                </template>

                <button type="button"
                        @click="prevPhoto()"
                        aria-label="Foto sebelumnya"
                        class="absolute left-3 sm:left-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-charcoal/70 hover:bg-white hover:text-charcoal border border-white/20 text-white flex items-center justify-center transition cursor-pointer backdrop-blur-md">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button"
                        @click="nextPhoto()"
                        aria-label="Foto berikutnya"
                        class="absolute right-3 sm:right-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-charcoal/70 hover:bg-white hover:text-charcoal border border-white/20 text-white flex items-center justify-center transition cursor-pointer backdrop-blur-md">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            <div class="px-5 sm:px-6 py-4 border-t border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-xs text-white/70 leading-relaxed" x-text="activePhoto ? activePhoto.caption : ''"></p>
                <span class="font-mono text-[11px] text-white/60 shrink-0"
                      x-text="`${activePhotoIndex + 1} / ${photos.length}`"></span>
            </div>
        </div>
    </dialog>

    <!-- ===================================================================== -->
    <!-- SCROLLYTELLING ENGINE + PROGRESSIVE FALLBACKS                         -->
    <!-- ===================================================================== -->
    <script>
        function nkLanding(photos, storyMeta) {
            return {
                scrolled: false,
                mobileMenuOpen: false,
                galleryFilter: 'all',
                activeStory: 0,
                storyMeta: storyMeta || [],
                photos: photos || [],
                activePhotoIndex: 0,

                get activePhoto() {
                    return this.photos[this.activePhotoIndex] || null;
                },

                init() {
                    this.handleScroll();
                    this.initDialogClosedByFallback();
                    this.initStoryChapterObserver();
                    this.initStaggerRevealObserver();
                    this.initScrollProgressFallback();
                    this.initParallaxFallback();
                    this.$watch('galleryFilter', () => {
                        this.$nextTick(() => {
                            document.querySelectorAll('.gallery-reveal').forEach((el) => {
                                el.classList.add('is-visible');
                            });
                        });
                    });
                },

                handleScroll() {
                    const y = window.scrollY || window.pageYOffset || 0;
                    this.scrolled = y > 48;
                },

                scrollToChapter(index) {
                    const el = document.querySelector(`[data-story-chapter="${index}"]`);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                },

                openLightbox(index) {
                    this.activePhotoIndex = index;
                    const dlg = document.getElementById('galleryLightbox');
                    if (dlg && typeof dlg.showModal === 'function') {
                        dlg.showModal();
                    }
                },

                nextPhoto() {
                    if (!this.photos.length) return;
                    this.activePhotoIndex = (this.activePhotoIndex + 1) % this.photos.length;
                },

                prevPhoto() {
                    if (!this.photos.length) return;
                    this.activePhotoIndex = (this.activePhotoIndex - 1 + this.photos.length) % this.photos.length;
                },

                initStoryChapterObserver() {
                    const section = document.getElementById('layanan');
                    const chapters = Array.from(document.querySelectorAll('[data-story-chapter]'));
                    if (!section || !chapters.length) return;

                    let inView = false;
                    let ticking = false;

                    const updateActiveChapter = () => {
                        if (!inView || window.innerWidth < 1024) return;
                        const mid = window.innerHeight * 0.46;
                        let bestIdx = 0;
                        let bestDist = Infinity;
                        chapters.forEach((ch, idx) => {
                            const rect = ch.getBoundingClientRect();
                            const chMid = rect.top + rect.height / 2;
                            const dist = Math.abs(chMid - mid);
                            if (dist < bestDist) {
                                bestDist = dist;
                                bestIdx = idx;
                            }
                        });
                        if (this.activeStory !== bestIdx) {
                            this.activeStory = bestIdx;
                        }
                    };

                    const onScroll = () => {
                        if (!inView || ticking) return;
                        ticking = true;
                        requestAnimationFrame(() => {
                            updateActiveChapter();
                            ticking = false;
                        });
                    };

                    if ('IntersectionObserver' in window) {
                        const secObserver = new IntersectionObserver((entries) => {
                            inView = entries[0]?.isIntersecting ?? false;
                            if (inView) updateActiveChapter();
                        }, { rootMargin: '120px 0px' });
                        secObserver.observe(section);
                    } else {
                        inView = true;
                    }

                    window.addEventListener('scroll', onScroll, { passive: true });
                },

                initStaggerRevealObserver() {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    if (!('IntersectionObserver' in window)) return;

                    document.documentElement.classList.add('js-reveal-ready');
                    const els = document.querySelectorAll('.reveal-up, .gallery-reveal');
                    const observer = new IntersectionObserver((entries) => {
                        for (const entry of entries) {
                            if (entry.isIntersecting) {
                                entry.target.classList.add('is-visible');
                                observer.unobserve(entry.target);
                            }
                        }
                    }, { threshold: 0.14, rootMargin: '0px 0px -36px 0px' });

                    els.forEach((el) => observer.observe(el));
                },

                initScrollProgressFallback() {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    if (CSS.supports('animation-timeline', 'scroll()')) return;

                    const bar = document.getElementById('scrollProgress');
                    if (!bar) return;

                    const syncBar = () => {
                        const max = document.documentElement.scrollHeight - window.innerHeight;
                        const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
                        bar.style.transform = `scaleX(${ratio})`;
                    };
                    window.addEventListener('scroll', syncBar, { passive: true });
                    syncBar();
                },

                initParallaxFallback() {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    if (CSS.supports('(animation-timeline: view()) and (animation-range: entry)')) return;

                    const hero = document.getElementById('heroStage');
                    const bg = document.querySelector('.hero-parallax-bg');
                    if (!hero || !bg) return;

                    let raf = false;
                    const syncHero = () => {
                        const h = hero.offsetHeight || 1;
                        const p = Math.min(1, Math.max(0, window.scrollY / h));
                        bg.style.transform = `translate3d(0, ${p * 12}%, 0) scale(${1.01 + p * 0.09})`;
                    };
                    window.addEventListener('scroll', () => {
                        if (!raf) {
                            raf = true;
                            requestAnimationFrame(() => { syncHero(); raf = false; });
                        }
                    }, { passive: true });
                    syncHero();
                },

                initDialogClosedByFallback() {
                    if ('closedBy' in HTMLDialogElement.prototype) return;
                    const dlg = document.getElementById('galleryLightbox');
                    if (!dlg) return;

                    const isOutside = (e) => {
                        const r = dlg.getBoundingClientRect();
                        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                    };
                    let pressedOutside = false;
                    dlg.addEventListener('pointerdown', (e) => { pressedOutside = isOutside(e); });
                    dlg.addEventListener('pointerup', (e) => {
                        if (pressedOutside && isOutside(e)) {
                            dlg.close();
                        }
                    });
                }
            };
        }
    </script>
</body>
</html>
