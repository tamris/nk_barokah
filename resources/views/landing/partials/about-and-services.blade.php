    <!-- ===================================================================== -->
    <!-- SECTION 2: TENTANG NK BAROKAH (QUIET-LUXURY EDITORIAL STORY)          -->
    <!-- ===================================================================== -->
    <section id="tentang" class="relative bg-stone-bg py-24 sm:py-32 lg:py-36 overflow-x-clip">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-20 items-center">

                <!-- Editorial Framed Portrait with Scroll Curtain Reveal -->
                <div class="lg:col-span-5">
                    <div class="curtain-reveal relative rounded-3xl overflow-hidden bg-charcoal aspect-[3/4] shadow-[0_28px_64px_-28px_rgba(17,19,18,0.28)]">
                        <img src="{{ asset('images/landing/about-editorial.webp') }}"
                             alt="Suasana resepsi pernikahan megah di bawah plafon ombak, kain champagne, dan chandelier kristal NK Barokah"
                             loading="lazy"
                             decoding="async"
                             width="768" height="1024"
                             class="curtain-img w-full h-full object-cover object-center">
                    </div>
                </div>

                <!-- Brand Narrative & 3 Clean Standards -->
                <div class="lg:col-span-7 space-y-8">
                    <div class="space-y-4 reveal-up">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-forest">
                            01 — Tentang NK Barokah
                        </p>

                        <h2 class="font-display text-4xl sm:text-5xl lg:text-[3.5rem] font-medium text-ink leading-[1.06] tracking-tight">
                            Terpasang Rapi, <span class="italic text-forest">Bikin Acara Tenang</span>
                        </h2>

                        <p class="text-sm sm:text-base text-graphite leading-[1.85] max-w-xl">
                            Berbasis di Slawi, Tegal, <strong class="text-ink font-semibold">NK Barokah</strong> melayani sewa tenda dekorasi, pelaminan modern, dan perlengkapan pesta untuk pernikahan, lamaran, khitanan, hingga acara instansi di area Tegal, Brebes, dan Pemalang.
                        </p>

                        <p class="text-sm sm:text-base text-graphite leading-[1.85] max-w-xl">
                            Buat kami, detail kecil itu penting — kain plafon dan cover kursi selalu bersih, rangka berdiri kokoh, dan tim sudah mulai pasang dari H-2 supaya di hari H Anda tinggal fokus menyambut tamu.
                        </p>
                    </div>

                    <!-- Minimal Architectural Metrics Strip (Zero Card Clutter) -->
                    <div class="grid grid-cols-3 gap-6 pt-8 border-t border-hairline reveal-up" style="--reveal-delay: 100ms;">
                        <div>
                            <p class="font-display text-2xl sm:text-3xl font-semibold text-ink">H-2</p>
                            <p class="text-[11px] sm:text-xs text-graphite mt-1 leading-snug">Tenda terpasang sebelum hari H</p>
                        </div>
                        <div>
                            <p class="font-display text-2xl sm:text-3xl font-semibold text-ink">≤ {{ (int) ($settings['free_distance_km'] ?? 10) }} km</p>
                            <p class="text-[11px] sm:text-xs text-graphite mt-1 leading-snug">Gratis ongkir dari galeri Slawi</p>
                        </div>
                        <div>
                            <p class="font-display text-2xl sm:text-3xl font-semibold text-ink">Gratis</p>
                            <p class="text-[11px] sm:text-xs text-graphite mt-1 leading-snug">Survey lokasi biar ukuran tenda pas</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- SECTION 3: LAYANAN UTAMA — CLEAN LIGHT STICKY SCROLLYTELLING          -->
    <!-- ===================================================================== -->
    <section id="layanan" class="relative bg-white py-24 sm:py-32 lg:py-36 border-y border-hairline">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10">

            <!-- Section Heading -->
            <div class="max-w-2xl space-y-3.5 mb-14 lg:mb-20 reveal-up">
                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-forest">
                    02 — Layanan Utama
                </p>
                <h2 class="font-display text-4xl sm:text-5xl lg:text-[3.4rem] font-medium text-ink leading-[1.06] tracking-tight">
                    Siap Menangani <span class="italic text-forest">Berbagai Konsep Acara</span>
                </h2>
            </div>

            <!-- DESKTOP STICKY SCROLLYTELLING STAGE -->
            <div class="hidden lg:grid lg:grid-cols-12 gap-14 xl:gap-20 items-start">

                <!-- Left: 4 Scroll-Tracked Minimal Chapters -->
                <div class="lg:col-span-5 relative pl-8 border-l border-hairline">
                    @foreach($storyChapters as $cIdx => $chapter)
                        <article data-story-chapter="{{ $cIdx }}"
                                 class="min-h-[56vh] flex flex-col justify-center py-10 relative transition-opacity duration-500"
                                 :class="activeStory === {{ $cIdx }} ? 'opacity-100' : 'opacity-30 hover:opacity-60'">

                            <!-- Active Vertical Emerald Hairline Indicator -->
                            <span class="absolute -left-[33px] top-1/2 -translate-y-1/2 w-[2px] rounded-full transition-all duration-500"
                                  :class="activeStory === {{ $cIdx }} ? 'h-20 bg-forest' : 'h-4 bg-transparent'"></span>

                            <div class="space-y-4">
                                <div class="flex items-center gap-3 text-xs">
                                    <span class="font-mono font-semibold text-forest">{{ $chapter['num'] }}</span>
                                    <span class="h-px w-6 bg-hairline"></span>
                                    <span class="uppercase tracking-[0.18em] text-[10.5px] font-semibold text-graphite">{{ $chapter['label'] }}</span>
                                </div>

                                <h3 class="font-display text-4xl font-medium text-ink leading-[1.12] tracking-tight">
                                    {{ $chapter['title'] }}
                                </h3>

                                <p class="text-sm text-graphite leading-[1.85]">
                                    {{ $chapter['desc'] }}
                                </p>

                                <p class="font-mono text-[11px] text-ink/70 pt-1">
                                    {{ $chapter['spec'] }}
                                </p>

                                <div class="pt-2">
                                    <a href="{{ $chapter['wa_url'] }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-2 text-xs font-semibold text-forest hover:text-ink transition group">
                                        <span>{{ $chapter['cta'] ?? 'Cek jadwal layanan ini' }}</span>
                                        <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Right: Sticky Viewport-Locked Cross-Fading Photo Canvas -->
                <div class="lg:col-span-7 lg:sticky lg:top-24">
                    <div class="relative rounded-3xl overflow-hidden bg-stone-bg h-[72vh] max-h-[640px] shadow-[0_32px_70px_-32px_rgba(17,19,18,0.22)]">
                        @foreach($storyChapters as $cIdx => $chapter)
                            <div class="absolute inset-0 transition-all duration-700 ease-out"
                                 :class="activeStory === {{ $cIdx }}
                                     ? 'opacity-100 scale-100 z-10'
                                     : 'opacity-0 scale-[1.04] z-0 pointer-events-none'">
                                <img src="{{ $chapter['image'] }}"
                                     alt="{{ $chapter['title'] }} — NK Barokah"
                                     loading="lazy"
                                     decoding="async"
                                     width="1184" height="790"
                                     class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-gradient-to-t from-charcoal/55 via-transparent to-transparent"></div>
                            </div>
                        @endforeach

                        <!-- Minimal Counter & Progress Dots -->
                        <div class="absolute bottom-6 inset-x-6 z-20 flex items-end justify-between gap-4 text-white">
                            <div>
                                <span class="font-mono text-[11px] tracking-widest text-white/75"
                                      x-text="`0${activeStory + 1} / 0{{ count($storyChapters) }}`"></span>
                                <p class="font-display text-2xl mt-0.5 leading-snug"
                                   x-text="storyMeta[activeStory]?.title"></p>
                            </div>
                            <div class="flex items-center gap-2 pb-1">
                                @foreach($storyChapters as $cIdx => $chapter)
                                    <button type="button"
                                            @click="scrollToChapter({{ $cIdx }})"
                                            aria-label="Pilih layanan {{ $chapter['num'] }}"
                                            class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                                            :class="activeStory === {{ $cIdx }} ? 'w-7 bg-white' : 'w-2 bg-white/40 hover:bg-white/70'"></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MOBILE CLEAN STACKED SERVICE CARDS -->
            <div class="lg:hidden space-y-8">
                @foreach($storyChapters as $chapter)
                    <article class="space-y-4 reveal-up">
                        <div class="rounded-2xl overflow-hidden bg-stone-bg aspect-[16/10]">
                            <img src="{{ $chapter['image'] }}"
                                 alt="{{ $chapter['title'] }}"
                                 loading="lazy"
                                 decoding="async"
                                 width="1184" height="790"
                                 class="w-full h-full object-cover">
                        </div>
                        <div class="space-y-2">
                            <p class="font-mono text-[11px] text-forest">{{ $chapter['num'] }} · {{ $chapter['label'] }}</p>
                            <h3 class="font-display text-3xl font-medium text-ink leading-tight">{{ $chapter['title'] }}</h3>
                            <p class="text-xs sm:text-sm text-graphite leading-relaxed">{{ $chapter['desc'] }}</p>
                            <p class="font-mono text-[11px] text-ink/65 pt-0.5">{{ $chapter['spec'] }}</p>
                            <div class="pt-1.5">
                                <a href="{{ $chapter['wa_url'] }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-forest hover:text-ink transition">
                                    <span>{{ $chapter['cta'] ?? 'Cek jadwal layanan ini' }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

        </div>
    </section>
