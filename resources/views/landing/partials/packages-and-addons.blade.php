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
                        Pilih Paketnya, <span class="italic text-forest">Harganya Jelas di Depan</span>
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-graphite max-w-sm leading-relaxed">
                    Sudah termasuk pemakaian hingga <strong class="text-ink font-semibold">{{ $settings['standard_package_max_days'] ?? 2 }} hari acara</strong> · Kunci tanggal cukup DP mulai <strong class="font-mono text-ink font-semibold">Rp {{ number_format((float) ($settings['min_dp_amount'] ?? 1000000), 0, ',', '.') }}</strong>.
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
                                <svg class="w-3.5 h-3.5 text-forest group-hover:text-white transition-colors shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/></svg>
                                <span>Cek Tanggal · {{ $pkg->name }}</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Concise Single-Row Custom / Sewa Alat Lepas Banner (Zero Add-on Grid Clutter) -->
            <div class="mt-8 rounded-3xl bg-stone-bg border border-hairline p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 reveal-up">
                <div class="space-y-1.5 max-w-2xl">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.18em] text-forest">
                        Acara di Gedung / Indoor · {{ $activeAddonsCount }}+ Item Ready
                    </p>
                    <h3 class="font-display text-2xl sm:text-3xl font-medium text-ink">
                        Acara di Gedung? Bisa Sewa Alatnya Saja
                    </h3>
                    <p class="text-xs sm:text-sm text-graphite leading-relaxed">
                        Kursi Futura, meja taplak, panggung, flooring, karpet, blower air, sound system + genset, sampai set prasmanan — semua bisa disewa satuan sesuai kebutuhan.
                    </p>
                </div>
                <a href="{{ $waCustomToolsUrl }}" target="_blank" rel="noopener noreferrer"
                   class="px-6 py-3.5 rounded-full bg-forest hover:bg-charcoal text-white text-xs font-semibold tracking-wide transition-all duration-300 inline-flex items-center justify-center gap-2 shrink-0">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/></svg>
                    <span>Cek Stok &amp; Harga Alat</span>
                </a>
            </div>

        </div>
    </section>
