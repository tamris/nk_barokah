<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPK #{{ $booking->invoice_number }} - {{ $booking->customer_name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #0f172a;
            background-color: #f1f5f9;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        @media print {
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            @page {
                size: A4 portrait;
                margin: 10mm 12mm;
            }
        }
    </style>
</head>
<body class="py-5 px-3 sm:px-5">
    @php
        $isSewaAlat = $booking->event_type === 'sewa_alat' || (float) $booking->package_price <= 0;
        $eventStart = \Carbon\Carbon::parse($booking->event_date)->locale('id');
        $eventEnd = ($booking->event_end_date ? \Carbon\Carbon::parse($booking->event_end_date) : $eventStart->copy())->locale('id');
        $durationDays = max(1, (int) ($booking->duration_days ?: ($eventStart->diffInDays($eventEnd) + 1)));

        $setupDateId = $booking->effective_setup_date->copy()->locale('id')->isoFormat('ddd, D MMM Y');
        $teardownDateId = $eventEnd->copy()->addDay()->locale('id')->isoFormat('ddd, D MMM Y');

        if ($eventStart->isSameDay($eventEnd)) {
            $eventDateCompact = $eventStart->isoFormat('ddd, D MMM Y');
        } elseif ($eventStart->month === $eventEnd->month && $eventStart->year === $eventEnd->year) {
            $eventDateCompact = $eventStart->isoFormat('D') . '–' . $eventEnd->isoFormat('D MMM Y') . " ({$durationDays} Hari)";
        } else {
            $eventDateCompact = $eventStart->isoFormat('D MMM') . '–' . $eventEnd->isoFormat('D MMM Y') . " ({$durationDays} Hari)";
        }

        $rawPhone = preg_replace('/\D+/', '', (string) ($booking->customer_phone ?? ''));
        $displayPhone = strlen($rawPhone) >= 9
            ? trim(chunk_split($rawPhone, 4, '-'), '-')
            : ($booking->customer_phone ?: '-');

        $isPaid = (float) $booking->remaining_balance <= 0 || strtolower((string) $booking->payment_type) === 'lunas';
        $isTempo = !$isPaid && (float) $booking->amount_paid <= 0;
        $tentSize = $booking->effective_tent_size;
        $rowNo = 1;
    @endphp

    <!-- Action Bar (Layar Saja) -->
    <div class="max-w-2xl mx-auto mb-4 flex items-center justify-between gap-2 no-print">
        <a href="{{ route('admin.bookings.index', ['booking_id' => $booking->id]) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali
        </a>

        <button onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zM7 9V5a2 2 0 012-2h6a2 2 0 012 2v4"/></svg>
            Cetak SPK
        </button>
    </div>

    <!-- Lembar SPK Ringkas & Siap Lapangan -->
    <main class="max-w-2xl mx-auto bg-white border border-slate-300 rounded-xl p-5 sm:p-6 shadow-sm print-sheet">

        <!-- 1. Kop Ringkas -->
        <header class="flex items-center justify-between gap-3 pb-3 border-b-2 border-slate-900">
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/logo.png') }}" alt="NK Barokah" class="h-9 w-auto object-contain shrink-0">
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900 leading-tight">NK BAROKAH TENDA</h1>
                    <p class="text-[10px] text-slate-600 truncate">
                        {{ $settings['warehouse_address'] ?? 'Jl. K.H. Ahmad Dahlan, Slawi Kulon, Tegal' }} · WA {{ $settings['cs_phone'] ?? '0822-2559-6931' }}
                    </p>
                </div>
            </div>

            <div class="text-right shrink-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-600">SURAT PERINTAH KERJA (SPK)</p>
                <p class="font-mono text-sm sm:text-base font-bold text-slate-900 leading-tight">#{{ $booking->invoice_number }}</p>
            </div>
        </header>

        <!-- 2. Jadwal Pasang · Acara · Bongkar (1 Baris Padat) -->
        <section class="mt-3 grid grid-cols-3 border border-slate-900 divide-x divide-slate-900 text-center">
            <div class="px-2 py-2 bg-slate-900 text-white">
                <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-300">
                    {{ $isSewaAlat ? 'Antar' : ($booking->setup_date ? 'Pasang (Khusus)' : 'Pasang (H-2)') }}
                </span>
                <span class="block text-xs sm:text-[13px] font-extrabold mt-0.5">{{ $setupDateId }}</span>
            </div>
            <div class="px-2 py-2 bg-white">
                <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-500">
                    {{ $isSewaAlat ? 'Pemakaian' : 'Tanggal Acara' }}
                </span>
                <span class="block text-xs sm:text-[13px] font-extrabold text-slate-900 mt-0.5">{{ $eventDateCompact }}</span>
            </div>
            <div class="px-2 py-2 bg-slate-50">
                <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-500">
                    {{ $isSewaAlat ? 'Ambil (H+1)' : 'Bongkar (H+1)' }}
                </span>
                <span class="block text-xs sm:text-[13px] font-extrabold text-slate-900 mt-0.5">{{ $teardownDateId }}</span>
            </div>
        </section>

        <!-- 3. Data Klien & Lokasi (2 Kolom Padat) -->
        <section class="mt-3 grid grid-cols-1 sm:grid-cols-2 border border-slate-300 divide-y sm:divide-y-0 sm:divide-x divide-slate-300 text-xs">
            <div class="p-3 space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-slate-500">Klien / Pemesan</span>
                    <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-300">
                        {{ $booking->event_type_label }}
                    </span>
                </div>
                <p class="text-sm font-extrabold text-slate-900 leading-snug">{{ $booking->customer_name }}</p>
                @if($booking->child_name)
                    <p class="text-[11px] text-slate-700">Ananda: <strong class="text-slate-900">{{ $booking->child_name }}</strong></p>
                @endif
                @if($booking->parents_name && $booking->parents_name !== '-')
                    <p class="text-[11px] text-slate-600">Ortu: <strong class="text-slate-800">{{ $booking->parents_name }}</strong></p>
                @endif
                <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 pt-0.5 text-[11px]">
                    <span class="font-mono font-bold text-slate-900">WA: {{ $displayPhone }}</span>
                    <span class="text-slate-500">Job: <strong class="text-slate-800">{{ $booking->job_source ?: ($booking->vendor_name ?: 'Langsung') }}</strong></span>
                </div>
            </div>

            <div class="p-3 space-y-1">
                <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-500">
                    {{ $isSewaAlat ? 'Lokasi Pengiriman' : 'Lokasi Pemasangan' }}
                </span>
                <p class="text-xs font-bold text-slate-900 leading-snug">
                    {{ $booking->venue_address ?: 'Alamat menyusul' }}
                </p>
                @if($booking->address_landmark && $booking->address_landmark !== '-')
                    <p class="text-[11px] text-slate-700">
                        Patokan: <strong class="text-slate-900">{{ $booking->address_landmark }}</strong>
                    </p>
                @endif
                <div class="pt-1 border-t border-slate-200 flex items-center justify-between gap-2 text-[11px]">
                    <span class="text-slate-500 font-semibold">Tagihan:</span>
                    @if($isPaid)
                        <span class="font-extrabold text-emerald-700">LUNAS (100%)</span>
                    @elseif($isTempo)
                        <span class="font-mono font-extrabold text-rose-700">BAYAR NANTI · Sisa Rp {{ number_format($booking->remaining_balance, 0, ',', '.') }}</span>
                    @else
                        <span class="font-mono font-extrabold text-rose-700">SISA Rp {{ number_format($booking->remaining_balance, 0, ',', '.') }}</span>
                    @endif
                </div>
            </div>
        </section>

        <!-- 4. Strip Spesifikasi Kain & Ukuran Tenda (1 Baris, Tanpa Duplikasi Paket) -->
        @if(!$isSewaAlat)
            <section class="mt-2.5 px-3 py-2 border border-slate-400 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Warna Kain:</span>
                    <span class="text-xs sm:text-sm font-extrabold uppercase text-slate-900">
                        {{ ($booking->tent_color_theme && $booking->tent_color_theme !== '-') ? $booking->tent_color_theme : 'Standar' }}
                    </span>
                </div>
                @if($tentSize)
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Ukuran:</span>
                        <span class="font-mono text-xs font-extrabold text-slate-900">{{ $tentSize }}</span>
                    </div>
                @endif
            </section>
        @endif

        <!-- 5. Checklist Muatan & Serah Terima (Padat 6 Kolom) -->
        <section class="mt-3">
            <div class="flex items-baseline justify-between mb-1">
                <h2 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Checklist Muatan &amp; Lapangan</h2>
                <span class="text-[10px] text-slate-500">Centang saat muat, pasang, &amp; bongkar</span>
            </div>

            <table class="w-full text-xs border-collapse border border-slate-400">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 text-[10px] uppercase font-extrabold">
                        <th class="border border-slate-400 py-1.5 px-2 w-8 text-center">No</th>
                        <th class="border border-slate-400 py-1.5 px-2.5 text-left">Item / Rincian Muatan</th>
                        <th class="border border-slate-400 py-1.5 px-2 w-20 text-center">Qty</th>
                        <th class="border border-slate-400 py-1.5 px-1.5 w-12 text-center">Muat</th>
                        <th class="border border-slate-400 py-1.5 px-1.5 w-12 text-center">{{ $isSewaAlat ? 'Antar' : 'Pasang' }}</th>
                        <th class="border border-slate-400 py-1.5 px-1.5 w-12 text-center">{{ $isSewaAlat ? 'Ambil' : 'Bongkar' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @if(!$isSewaAlat)
                        <tr>
                            <td class="border border-slate-300 py-2 px-2 text-center font-bold">{{ $rowNo++ }}</td>
                            <td class="border border-slate-300 py-2 px-2.5">
                                <span class="font-extrabold text-slate-900">{{ $booking->package_name }}</span>
                                @if($booking->effective_package_description !== '')
                                    <span class="block text-[11px] text-slate-700 leading-snug mt-0.5">{{ $booking->effective_package_description }}</span>
                                @endif
                            </td>
                            <td class="border border-slate-300 py-2 px-2 text-center font-mono font-bold whitespace-nowrap">1 Set</td>
                            <td class="border border-slate-300 py-2 px-1.5 text-center"><span class="inline-block w-3.5 h-3.5 border border-slate-600 rounded-[2px]"></span></td>
                            <td class="border border-slate-300 py-2 px-1.5 text-center"><span class="inline-block w-3.5 h-3.5 border border-slate-600 rounded-[2px]"></span></td>
                            <td class="border border-slate-300 py-2 px-1.5 text-center"><span class="inline-block w-3.5 h-3.5 border border-slate-600 rounded-[2px]"></span></td>
                        </tr>
                    @endif

                    @foreach($booking->addons as $ad)
                        <tr>
                            <td class="border border-slate-300 py-1.5 px-2 text-center text-slate-600 font-semibold">{{ $rowNo++ }}</td>
                            <td class="border border-slate-300 py-1.5 px-2.5 font-semibold text-slate-900">{{ $ad->addon_name }}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-center font-mono font-bold whitespace-nowrap">
                                {{ $ad->quantity }} {{ $ad->addon->unit ?? 'unit' }}
                            </td>
                            <td class="border border-slate-300 py-1.5 px-1.5 text-center"><span class="inline-block w-3.5 h-3.5 border border-slate-600 rounded-[2px]"></span></td>
                            <td class="border border-slate-300 py-1.5 px-1.5 text-center"><span class="inline-block w-3.5 h-3.5 border border-slate-600 rounded-[2px]"></span></td>
                            <td class="border border-slate-300 py-1.5 px-1.5 text-center"><span class="inline-block w-3.5 h-3.5 border border-slate-600 rounded-[2px]"></span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <!-- 6. Catatan Khusus Kru (Hanya Tampil Jika Ada) -->
        @if($booking->operational_notes || ($booking->survey_requested && $booking->survey_notes))
            <section class="mt-3 px-3 py-2 border border-slate-400 border-l-4 border-l-slate-900 bg-amber-50/60 text-xs">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-900 block">Catatan Lapangan:</span>
                @if($booking->operational_notes)
                    <p class="font-bold text-slate-900 mt-0.5 leading-snug whitespace-pre-line">{{ $booking->operational_notes }}</p>
                @endif
                @if($booking->survey_requested && $booking->survey_notes)
                    <p class="text-[11px] text-slate-700 mt-0.5">Survei: {{ $booking->survey_notes }}</p>
                @endif
            </section>
        @endif

        <!-- 7. Tanda Tangan Serah Terima (Ringkas) -->
        <section class="mt-5 pt-3 border-t border-slate-300 grid grid-cols-3 gap-4 text-center text-[11px]">
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-500">Gudang</p>
                <div class="h-11"></div>
                <p class="border-t border-slate-400 pt-1 text-slate-700 font-semibold">( ........................ )</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-500">Mandor / Driver</p>
                <div class="h-11"></div>
                <p class="border-t border-slate-400 pt-1 text-slate-700 font-semibold">( ........................ )</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-500">Penerima</p>
                <div class="h-11"></div>
                <p class="border-t border-slate-400 pt-1 text-slate-900 font-bold truncate">{{ $booking->customer_name }}</p>
            </div>
        </section>

        <!-- Footer 1 Baris -->
        <footer class="mt-4 pt-2 border-t border-slate-200 flex items-center justify-between text-[9px] text-slate-400">
            <span>Dicetak {{ now()->format('d/m/Y H:i') }} · NK Barokah Tenda</span>
            <span class="font-mono">#{{ $booking->invoice_number }}</span>
        </footer>

    </main>

</body>
</html>
