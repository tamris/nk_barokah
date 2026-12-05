    <!-- ===================================================================== -->
    <!-- SECTION 4: GALERI KARYA (CLEAN MUSEUM EXHIBITION GRID)                -->
    <!-- ===================================================================== -->
    <section id="galeri" class="relative bg-stone-bg py-24 sm:py-32 lg:py-36 overflow-x-clip">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10">

            <!-- Header & Minimal Filter Tabs -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12 lg:mb-14 reveal-up">
                <div class="space-y-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-forest">
                        03 — Galeri Karya
                    </p>
                    <h2 class="font-display text-4xl sm:text-5xl lg:text-[3.4rem] font-medium text-ink leading-[1.06] tracking-tight">
                        Portofolio <span class="italic text-forest">Tenda &amp; Dekorasi</span>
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
                            8, 9 => 'md:col-span-6',
                            default => 'md:col-span-4',
                        };
                        $allAspectClass = match($idx) {
                            0, 1 => 'aspect-[16/10] md:h-[420px] lg:h-[450px] md:aspect-auto',
                            8, 9 => 'aspect-[16/10] md:h-[380px] lg:h-[410px] md:aspect-auto',
                            default => 'aspect-[4/3] md:h-[310px] md:aspect-auto',
                        };
                        $staggerIndex = match($idx) {
                            0, 2, 5, 8 => 0,
                            1, 3, 6, 9 => 1,
                            default    => 2,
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

        </div>
    </section>
