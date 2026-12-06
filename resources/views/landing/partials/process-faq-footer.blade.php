    <!-- ===================================================================== -->
    <!-- SECTION 6: GRAND CLOSING STATEMENT & MINIMAL ARCHITECTURAL FOOTER     -->
    <!-- ===================================================================== -->
    <section id="kontak" class="relative bg-charcoal text-white pt-24 sm:pt-32 pb-12 overflow-hidden">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10">

            <!-- Clean Centered Editorial Closing Statement -->
            <div class="max-w-3xl mx-auto text-center space-y-6 pb-20 sm:pb-24 reveal-up">
                <p class="text-[11px] font-semibold uppercase tracking-[0.26em] text-white/55">
                    Sudah Punya Tanggal Acara?
                </p>

                <h2 class="font-display text-4xl sm:text-5xl lg:text-[3.75rem] font-medium text-white leading-[1.06] tracking-tight">
                    Amankan Tanggal Anda <span class="block italic text-white/75 mt-1">Sebelum Terisi Penuh</span>
                </h2>

                <p class="text-sm sm:text-base text-white/65 max-w-xl mx-auto leading-relaxed">
                    Cukup kirim tanggal dan lokasi acara lewat WhatsApp — admin kami bantu cek slot kosong, rekomendasikan paket yang pas, lalu kirimkan link reservasi resmi untuk mengunci tanggal Anda.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 pt-3">
                    <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener noreferrer"
                       class="w-full sm:w-auto px-8 py-4 rounded-full bg-white hover:bg-stone-bg text-charcoal font-semibold text-xs sm:text-sm tracking-wide transition-all duration-300 inline-flex items-center justify-center gap-2.5 active:scale-[0.98]">
                        <svg class="w-4 h-4 text-forest shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/></svg>
                        <span>Cek Tanggal via WhatsApp</span>
                    </a>
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"
                       class="w-full sm:w-auto px-7 py-4 rounded-full bg-transparent hover:bg-white/[0.08] text-white border border-white/20 font-medium text-xs sm:text-sm tracking-wide transition-all duration-300 inline-flex items-center justify-center gap-2">
                        <span>Lihat Lokasi Galeri</span>
                    </a>
                </div>
            </div>

            <!-- Minimal Architectural Footer -->
            <footer class="pt-12 border-t border-white/10">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-12">
                    <!-- Brand -->
                    <div class="md:col-span-5 space-y-3.5">
                        <a href="#top" class="inline-flex items-center gap-3">
                            <img src="{{ asset('images/logo.png') }}" alt="NK Barokah" loading="lazy" width="38" height="38" class="h-9 w-auto object-contain">
                            <span class="font-display text-2xl font-medium tracking-wide text-white">NK Barokah</span>
                        </a>
                        <p class="text-xs text-white/55 leading-relaxed max-w-sm">
                            Sewa tenda dekorasi, pelaminan modern, dan perlengkapan pesta rapi &amp; siap pakai — melayani Slawi, Tegal, Brebes, dan Pemalang.
                        </p>
                    </div>

                    <!-- Navigation -->
                    <div class="md:col-span-3 space-y-3">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/45">Navigasi</p>
                        <ul class="space-y-2.5 text-xs text-white/70">
                            <li><a href="#tentang" class="hover:text-white transition">Tentang</a></li>
                            <li><a href="#layanan" class="hover:text-white transition">Layanan</a></li>
                            <li><a href="#galeri" class="hover:text-white transition">Galeri Karya</a></li>
                            <li><a href="#paket" class="hover:text-white transition">Pilihan Paket</a></li>
                        </ul>
                    </div>

                    <!-- Address & Contact -->
                    <div class="md:col-span-4 space-y-3">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/45">Galeri &amp; Kontak</p>
                        <div class="space-y-2.5 text-xs text-white/70 leading-relaxed">
                            <p>
                                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition">
                                    {{ $settings['warehouse_address'] ?? 'Jl. K.H. Ahmad Dahlan, Slawi Kulon, Kec. Slawi, Kab. Tegal' }}
                                </a>
                            </p>
                            <p>
                                <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener noreferrer" class="font-mono text-white hover:underline">
                                    {{ $waDisplay }}
                                </a>
                                <span class="text-white/45"> · 08:00 – 20:00 WIB</span>
                            </p>
                            <div class="pt-1 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs">
                                <a href="https://www.instagram.com/nkbarokah/" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 text-white/75 hover:text-white transition">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                        <defs>
                                            <linearGradient id="ig-grad-footer" x1="0%" y1="100%" x2="100%" y2="0%">
                                                <stop offset="0%" stop-color="#FD5949"/>
                                                <stop offset="45%" stop-color="#D6249F"/>
                                                <stop offset="100%" stop-color="#285AEB"/>
                                            </linearGradient>
                                        </defs>
                                        <path fill="url(#ig-grad-footer)" d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069ZM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0Zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324ZM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881Z"/>
                                    </svg>
                                    <span>@nkbarokah</span>
                                </a>
                                <a href="mailto:nkbarokah@gmail.com"
                                   class="inline-flex items-center gap-1.5 text-white/75 hover:text-white transition">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                        <path fill="#4285F4" d="M2 18.5V7.5l4 3V20H3.5A1.5 1.5 0 0 1 2 18.5Z"/>
                                        <path fill="#34A853" d="M18 20v-9.5l4-3v11A1.5 1.5 0 0 1 20.5 20H18Z"/>
                                        <path fill="#EA4335" d="M6 10.5V5l6 4.5L18 5v5.5L12 15l-6-4.5Z"/>
                                        <path fill="#C5221F" d="M2 7.5V6a2 2 0 0 1 3.2-1.6L6 5v5.5l-4-3Z"/>
                                        <path fill="#FBBC04" d="M18 10.5V5l.8-.6A2 2 0 0 1 22 6v1.5l-4 3Z"/>
                                    </svg>
                                    <span>nkbarokah@gmail.com</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-6 border-t border-white/10 text-center sm:text-left text-[11px] text-white/45">
                    <p>&copy; {{ date('Y') }} NK Barokah. Seluruh hak cipta dilindungi.</p>
                </div>
            </footer>
        </div>
    </section>
