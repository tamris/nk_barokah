    <!-- ===================================================================== -->
    <!-- SECTION 6: GRAND CLOSING STATEMENT & MINIMAL ARCHITECTURAL FOOTER     -->
    <!-- ===================================================================== -->
    <section id="kontak" class="relative bg-charcoal text-white pt-24 sm:pt-32 pb-12 overflow-hidden">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10">

            <!-- Clean Centered Editorial Closing Statement -->
            <div class="max-w-3xl mx-auto text-center space-y-6 pb-20 sm:pb-24 reveal-up">
                <p class="text-[11px] font-semibold uppercase tracking-[0.26em] text-white/55">
                    Mulai Diskusi Acara Anda
                </p>

                <h2 class="font-display text-4xl sm:text-5xl lg:text-[3.75rem] font-medium text-white leading-[1.05] tracking-tight">
                    Cek Ketersediaan Tanggal <span class="italic text-white/75">Bersama Tim Kami</span>
                </h2>

                <p class="text-sm sm:text-base text-white/65 max-w-xl mx-auto leading-relaxed">
                    Hubungi admin NK Barokah melalui WhatsApp untuk menanyakan tanggal kosong, berkonsultasi mengenai konsep tenda, dan mendapatkan tautan formulir reservasi resmi.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 pt-3">
                    <a href="{{ $waConsultUrl }}" target="_blank" rel="noopener noreferrer"
                       class="w-full sm:w-auto px-8 py-4 rounded-full bg-white hover:bg-stone-bg text-charcoal font-semibold text-xs sm:text-sm tracking-wide transition-all duration-300 inline-flex items-center justify-center gap-2.5 active:scale-[0.98]">
                        <svg class="w-4 h-4 text-forest" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        <span>Hubungi via WhatsApp</span>
                    </a>
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"
                       class="w-full sm:w-auto px-7 py-4 rounded-full bg-transparent hover:bg-white/[0.08] text-white border border-white/20 font-medium text-xs sm:text-sm tracking-wide transition-all duration-300 inline-flex items-center justify-center gap-2">
                        <span>Lokasi Galeri (Maps)</span>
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
                            Persewaan tenda dekorasi, pelaminan modern, dan perlengkapan pesta berstandar estetika tinggi — melayani Slawi, Tegal, Brebes, dan Pemalang.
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
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <rect x="2.5" y="2.5" width="19" height="19" rx="5" stroke-width="1.8"/>
                                        <circle cx="12" cy="12" r="4" stroke-width="1.8"/>
                                        <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                                    </svg>
                                    <span>@nkbarokah</span>
                                </a>
                                <a href="mailto:nkbarokah@gmail.com"
                                   class="inline-flex items-center gap-1.5 text-white/75 hover:text-white transition">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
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
