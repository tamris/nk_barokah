    <!-- ===================================================================== -->
    <!-- SECTION 4: GALERI KARYA (CLEAN MUSEUM EXHIBITION GRID)                -->
    <!-- ===================================================================== -->
    <section id="galeri" class="relative bg-stone-bg pt-24 sm:pt-32 lg:pt-36 pb-20 sm:pb-24 lg:pb-28 overflow-x-clip">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10">

            <!-- Header & Minimal Filter Tabs -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12 lg:mb-14 reveal-up">
                <div class="space-y-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-forest">
                        03 — Galeri Karya
                    </p>
                    <h2 class="font-display text-4xl sm:text-5xl lg:text-[3.4rem] font-medium text-ink leading-[1.06] tracking-tight">
                        Hasil Pemasangan <span class="italic text-forest">di Lapangan</span>
                    </h2>
                </div>

                <!-- Minimal Category Filter Pills -->
                <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter kategori galeri">
                    @php
                        $galleryTabs = [
                            ['id' => 'all', 'label' => 'Semua'],
                            ['id' => 'tenda', 'label' => 'Tenda & Plafon'],
                            ['id' => 'pelaminan', 'label' => 'Pelaminan'],
                            ['id' => 'banquet', 'label' => 'Banquet'],
                        ];
                    @endphp
                    @foreach($galleryTabs as $tab)
                        <button type="button"
                                role="tab"
                                :aria-selected="galleryFilter === '{{ $tab['id'] }}'"
                                @click="galleryFilter = '{{ $tab['id'] }}'"
                                :class="galleryFilter === '{{ $tab['id'] }}'
                                    ? 'bg-forest text-white border-forest font-semibold'
                                    : 'bg-white text-graphite border-hairline hover:border-ink/30 hover:text-ink font-medium'"
                                class="px-4 py-2 rounded-full text-xs border transition-all duration-300 cursor-pointer">
                            {{ $tab['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Asymmetric Editorial Bento Grid -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-5 lg:gap-6">
                @foreach($galleryItems as $idx => $item)
                    @php
                        $colSpan = match($idx) {
                            0 => 'md:col-span-7',
                            1 => 'md:col-span-5',
                            8, 9, 10, 11 => 'md:col-span-6',
                            default => 'md:col-span-4',
                        };
                        $allAspectClass = match($idx) {
                            0, 1 => 'aspect-[16/10] md:h-[420px] lg:h-[450px] md:aspect-auto',
                            8, 9, 10, 11 => 'aspect-[16/10] md:h-[380px] lg:h-[410px] md:aspect-auto',
                            default => 'aspect-[4/3] md:h-[310px] md:aspect-auto',
                        };
                        $staggerIndex = match($idx) {
                            0, 2, 5, 8, 10 => 0,
                            1, 3, 6, 9, 11 => 1,
                            default        => 2,
                        };
                    @endphp
                    <figure x-show="galleryFilter === 'all' || galleryFilter === '{{ $item['category'] }}'"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 translate-y-3"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            :class="galleryFilter === 'all' ? '{{ $colSpan }}' : 'md:col-span-6'"
                            style="--gal-delay: {{ $staggerIndex * 75 }}ms;"
                            class="gallery-reveal group relative rounded-3xl overflow-hidden bg-charcoal">
                        <button type="button"
                                @click="openLightbox({{ $idx }})"
                                aria-label="Perbesar foto {{ $item['title'] }}"
                                class="block w-full h-full text-left cursor-zoom-in focus:outline-none focus-visible:ring-2 focus-visible:ring-forest">
                            <div class="relative w-full overflow-hidden"
                                 :class="galleryFilter === 'all' ? '{{ $allAspectClass }}' : 'aspect-[16/10] md:h-[360px] lg:h-[380px] md:aspect-auto'">
                                <img src="{{ $item['src'] }}"
                                     alt="{{ $item['title'] }} — NK Barokah"
                                     loading="lazy"
                                     decoding="async"
                                     width="1184" height="790"
                                     class="gallery-reveal-img w-full h-full object-cover">

                                <div class="absolute inset-0 bg-gradient-to-t from-charcoal/85 via-charcoal/15 to-transparent opacity-80 group-hover:opacity-95 transition-opacity duration-500"></div>

                                <figcaption class="gallery-reveal-caption absolute bottom-0 inset-x-0 p-5 sm:p-7 flex items-end justify-between gap-4">
                                    <div>
                                        <span class="text-[10px] font-semibold uppercase tracking-[0.2em] text-white/75 block">
                                            {{ $item['tag'] }}
                                        </span>
                                        <h3 class="font-display text-2xl sm:text-[1.6rem] font-medium text-white mt-0.5 leading-snug">
                                            {{ $item['title'] }}
                                        </h3>
                                    </div>
                                    <span class="w-9 h-9 rounded-full bg-charcoal/55 border border-white/25 text-white flex items-center justify-center shrink-0 group-hover:bg-white group-hover:text-charcoal transition-colors duration-300">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14zm0-10v6m-3-3h6"/></svg>
                                    </span>
                                </figcaption>
                            </div>
                        </button>
                    </figure>
                @endforeach
            </div>

            <!-- Editorial Full-Width Instagram Showcase Banner (Matches Gallery Bento Width) -->
            <div class="mt-6 lg:mt-8 reveal-up">
                <a href="https://www.instagram.com/nkbarokah/" target="_blank" rel="noopener noreferrer"
                   class="group block rounded-3xl bg-white border border-hairline hover:border-forest/35 p-5 sm:p-7 lg:px-10 lg:py-8 shadow-[0_18px_50px_-30px_rgba(17,19,18,0.14)] hover:shadow-[0_24px_60px_-28px_rgba(15,61,56,0.18)] transition-all duration-500">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 lg:gap-10">

                        <!-- Left: Compact IG Profile Header + Natural Copy -->
                        <div class="space-y-3.5 min-w-0">
                            <!-- Always-Horizontal Avatar + Handle Row (No Dead Space on Mobile) -->
                            <div class="flex items-center gap-3.5">
                                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full p-[2.5px] bg-gradient-to-tr from-[#FD5949] via-[#D6249F] to-[#285AEB] shrink-0 group-hover:scale-105 transition-transform duration-300">
                                    <div class="w-full h-full rounded-full bg-white p-1.5 flex items-center justify-center">
                                        <img src="{{ asset('images/logo.png') }}" alt="NK Barokah" loading="lazy" width="44" height="44" class="w-full h-full object-contain">
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <span class="inline-flex items-center gap-1.5 text-sm font-bold text-ink tracking-tight">
                                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                            <defs>
                                                <linearGradient id="ig-grad-gallery" x1="0%" y1="100%" x2="100%" y2="0%">
                                                    <stop offset="0%" stop-color="#FD5949"/>
                                                    <stop offset="45%" stop-color="#D6249F"/>
                                                    <stop offset="100%" stop-color="#285AEB"/>
                                                </linearGradient>
                                            </defs>
                                            <path fill="url(#ig-grad-gallery)" d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069ZM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0Zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324ZM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881Z"/>
                                        </svg>
                                        <span>@nkbarokah</span>
                                    </span>
                                    <p class="text-[11px] text-graphite mt-0.5 truncate">Instagram Resmi NK Barokah</p>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <h3 class="font-display text-2xl sm:text-[1.85rem] font-medium text-ink leading-tight tracking-tight">
                                    Lihat Video &amp; Koleksi Pemasangan Lainnya
                                </h3>

                                <p class="text-xs sm:text-sm text-graphite leading-relaxed max-w-xl">
                                    Intip reels suasana malam hari, inspirasi warna kain, dan ratusan dokumentasi acara langsung di Instagram kami.
                                </p>
                            </div>
                        </div>

                        <!-- Right: Mini Cached Thumbnail Preview Strip + Action Pill -->
                        <div class="flex items-center justify-between lg:justify-end gap-4 sm:gap-5 shrink-0 pt-4 lg:pt-0 border-t lg:border-t-0 border-hairline">
                            <div class="flex items-center -space-x-2.5" aria-hidden="true">
                                <img src="{{ asset('images/landing/vvip-gelombang-1.webp') }}" alt="" loading="lazy" decoding="async" width="56" height="56"
                                     class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl object-cover ring-2 ring-white shadow-sm group-hover:-translate-y-0.5 transition-transform duration-300">
                                <img src="{{ asset('images/landing/vip-tirai-hall.webp') }}" alt="" loading="lazy" decoding="async" width="56" height="56"
                                     class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl object-cover ring-2 ring-white shadow-sm group-hover:-translate-y-1 transition-transform duration-300 delay-75">
                                <img src="{{ asset('images/landing/pelaminan-modern-8m.webp') }}" alt="" loading="lazy" decoding="async" width="56" height="56"
                                     class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl object-cover ring-2 ring-white shadow-sm group-hover:-translate-y-0.5 transition-transform duration-300 delay-100">
                            </div>

                            <span class="inline-flex items-center gap-2 px-5 sm:px-6 py-3 rounded-full bg-charcoal group-hover:bg-forest text-white text-xs font-semibold tracking-wide transition-colors duration-300 shrink-0">
                                <span>Buka Instagram</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-300 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </span>
                        </div>

                    </div>
                </a>
            </div>

        </div>
    </section>
