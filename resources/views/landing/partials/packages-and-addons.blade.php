    <!-- ===================================================================== -->
    <!-- SECTION 5: PILIHAN PAKET (CLEAN ARCHITECTURAL PRICING, LIVE DB)       -->
    <!-- ===================================================================== -->
    <section id="paket" class="relative bg-white py-24 sm:py-32 lg:py-36 border-t border-hairline">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10">

            <!-- Section Heading -->
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-14 lg:mb-16 reveal-up">
                <div class="max-w-xl space-y-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-forest">
                        04 — Pilihan Paket
                    </p>
                    <h2 class="font-display text-4xl sm:text-5xl lg:text-[3.4rem] font-medium text-ink leading-[1.06] tracking-tight">
                        Harga Transparan <span class="italic text-forest">Sesuai Kebutuhan</span>
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-graphite max-w-sm leading-relaxed">
                    Berlaku hingga <strong class="text-ink font-semibold">{{ $settings['standard_package_max_days'] ?? 2 }} hari acara</strong> · DP mulai <strong class="font-mono text-ink font-semibold">Rp {{ number_format((float) ($settings['min_dp_amount'] ?? 1000000), 0, ',', '.') }}</strong> setelah konfirmasi jadwal dengan admin.
                </p>
            </div>

            <!-- Balanced Architectural Package Grid (Symmetric 6-col desktop layout for 5 packages) -->
            @php
                $pkgCount = $packages->count();
                $useTwoColLastRow = ($pkgCount % 3 === 2);
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-6">
                @foreach($packages as $pIdx => $pkg)
                    @php
                        $rawDesc = trim((string) $pkg->description);
                        $inclusions = collect(preg_split('/\s*,\s*|\s+dan\s+/i', rtrim($rawDesc, '.')))
                            ->map(fn ($s) => ucfirst(trim($s)))
                            ->filter()
                            ->values();
                        $isInLastTwo = $useTwoColLastRow && $pIdx >= ($pkgCount - 2);
                        $lgSpan = $isInLastTwo ? 'lg:col-span-3' : 'lg:col-span-2';
                    @endphp

                    <article class="{{ $lgSpan }} group bg-stone-bg/65 hover:bg-white rounded-3xl p-7 sm:p-8 border border-hairline hover:border-forest/40 hover:shadow-[0_24px_54px_-28px_rgba(17,19,18,0.16)] transition-all duration-500 flex flex-col justify-between reveal-up"
                             style="--reveal-delay: {{ ($pIdx % 3) * 80 }}ms;">
                        <div>
                            <h3 class="font-display text-3xl font-medium text-ink tracking-tight leading-tight">
                                {{ $pkg->name }}
                            </h3>

                            <div class="mt-3 pb-6 border-b border-hairline flex items-baseline gap-1.5">
                                <span class="text-xs font-medium text-graphite">Rp</span>
                                <span class="font-mono text-2xl sm:text-[1.7rem] font-semibold tracking-tight tabular-nums text-forest">
                                    {{ number_format((float) $pkg->base_price, 0, ',', '.') }}
                                </span>
                                <span class="text-[11px] text-graphite">/ acara</span>
                            </div>

                            <ul class="mt-6 space-y-2.5 text-xs sm:text-[13px] text-graphite">
                                @foreach($inclusions as $inc)
                                    <li class="flex items-start gap-2.5 leading-relaxed">
                                        <span class="w-1 h-1 rounded-full bg-forest mt-2 shrink-0"></span>
                                        <span>{{ $inc }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="pt-7 mt-7 border-t border-hairline">
                            <a href="{{ $pkg->wa_url }}" target="_blank" rel="noopener noreferrer"
                               class="w-full py-3.5 px-5 rounded-full bg-white group-hover:bg-forest text-ink group-hover:text-white border border-hairline group-hover:border-forest text-xs font-semibold tracking-wide transition-all duration-300 flex items-center justify-center gap-2">
                                <span>Tanya {{ $pkg->name }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Concise Single-Row Custom / Sewa Alat Lepas Banner (Zero Add-on Grid Clutter) -->
            <div class="mt-8 rounded-3xl bg-stone-bg border border-hairline p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 reveal-up">
                <div class="space-y-1.5 max-w-2xl">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.18em] text-forest">
                        Indoor / Gedung · {{ $activeAddonsCount }}+ Pilihan Perlengkapan
                    </p>
                    <h3 class="font-display text-2xl sm:text-3xl font-medium text-ink">
                        Butuh Sewa Alat Pesta Lepas Tanpa Tenda?
                    </h3>
                    <p class="text-xs sm:text-sm text-graphite leading-relaxed">
                        Tersedia sewa satuan kursi Futura, meja taplak, panggung, flooring, karpet, blower air, sound system + genset, hingga set prasmanan untuk acara di gedung atau hotel.
                    </p>
                </div>
                <a href="{{ $waCustomToolsUrl }}" target="_blank" rel="noopener noreferrer"
                   class="px-6 py-3.5 rounded-full bg-forest hover:bg-charcoal text-white text-xs font-semibold tracking-wide transition-all duration-300 inline-flex items-center justify-center gap-2 shrink-0">
                    <span>Tanya Daftar Alat via WA</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
            </div>

        </div>
    </section>
