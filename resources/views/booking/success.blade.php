<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Reservasi Berhasil Diajukan | NK Barokah</title>

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Typography: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#F0FDF8',
                            100: '#DCFCEE',
                            200: '#BBF7DE',
                            500: '#168579',
                            600: '#045D56', // NK Barokah Primary Emerald
                            700: '#034B45',
                            800: '#023B36',
                            900: '#022E2A',
                        }
                    },
                    boxShadow: {
                        'subtle': '0 1px 2px 0 rgba(0, 0, 0, 0.04)',
                        'card': '0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 20px 25px -5px rgba(0, 0, 0, 0.02)',
                        'pill': '0 4px 14px -2px rgba(4, 93, 86, 0.28)',
                    }
                }
            }
        }
    </script>
    <style>
        .pb-safe { padding-bottom: max(1.25rem, env(safe-area-inset-bottom)); }
        .pt-safe { padding-top: max(1.25rem, env(safe-area-inset-top)); }
        * { -webkit-tap-highlight-color: transparent; }
    </style>
</head>
<body class="min-h-full bg-slate-50 text-slate-900 font-sans antialiased flex items-center justify-center p-4 sm:p-6 pb-safe pt-safe">

    <!-- Single Elegant Centered Card -->
    <div class="max-w-md w-full bg-white rounded-[28px] border border-slate-200/90 shadow-card p-6 sm:p-8 text-center space-y-6">

        <!-- Brand Logo -->
        <img src="{{ asset('images/logo.png') }}" alt="NK Barokah Logo" class="h-11 w-auto object-contain mx-auto">

        <!-- Minimal Soft Checkmark Icon -->
        <div class="w-14 h-14 rounded-full bg-brand-50 border border-brand-200/70 text-brand-600 flex items-center justify-center mx-auto shadow-2xs">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
        </div>

        <!-- Header Content -->
        <div class="space-y-2">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-mono font-bold tracking-wider">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-600"></span>
                <span>#{{ $booking->invoice_number }}</span>
            </div>

            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900">
                Reservasi Berhasil Diajukan
            </h1>

            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed max-w-xs mx-auto">
                Terima kasih, <strong class="text-slate-900 font-semibold">{{ $booking->customer_name }}</strong>. 
                Permintaan {{ $booking->event_type === 'sewa_alat' ? 'sewa alat' : 'jadwal ' . strtolower($booking->event_type_label) }} Anda untuk 
                <strong class="text-brand-700 font-semibold">{{ $booking->formatted_event_date }}</strong> 
                telah berhasil dicatat.
            </p>
        </div>

        <!-- Summary Breakdown Card (Clean & Tidy) -->
        <div class="bg-[#F8FAFA] border border-[#EFF4F2] rounded-2xl p-4 text-left text-xs space-y-2.5">
            <div class="flex justify-between items-center pb-2 border-b border-slate-200/60">
                <span class="text-slate-400 uppercase tracking-wider text-[10px] font-semibold">{{ $booking->event_type === 'sewa_alat' ? 'Layanan' : 'Paket Pilihan' }}</span>
                <span class="font-bold text-slate-900">{{ $booking->package_name }}</span>
            </div>

            @if($booking->survey_requested && $booking->survey_date)
                @php
                    $slotText = match($booking->survey_time_slot) {
                        'morning'   => 'Pagi (09-12)',
                        'afternoon' => 'Siang (13-17)',
                        default     => 'Fleksibel',
                    };
                @endphp
                <div class="flex justify-between items-center text-slate-600">
                    <span>Survey Lokasi:</span>
                    <span class="font-semibold text-brand-800">
                        {{ \Carbon\Carbon::parse($booking->survey_date)->isoFormat('D MMM Y') }} ({{ $slotText }})
                    </span>
                </div>
            @endif

            <div class="flex justify-between items-center text-slate-600">
                <span>Tipe Pembayaran:</span>
                <span class="font-bold uppercase tracking-wider text-[10px] px-2 py-0.5 rounded-md {{ $booking->payment_type === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $booking->payment_type === 'lunas' ? 'Pelunasan (100%)' : 'Uang Muka (DP)' }}
                </span>
            </div>

            @if(($booking->transport_fee ?? 0) > 0)
                <div class="flex justify-between items-center text-slate-600">
                    <span>{{ ($booking->delivery_distance_km ?? 0) > 0 ? "Biaya Transport ({$booking->delivery_distance_km} km):" : 'Biaya Transport:' }}</span>
                    <span class="font-mono font-bold text-slate-900">+Rp {{ number_format($booking->transport_fee, 0, ',', '.') }}</span>
                </div>
            @endif

            <div class="flex justify-between items-center text-slate-600">
                <span>Nominal Ditransfer:</span>
                <span class="font-mono font-extrabold text-brand-700 text-sm">Rp {{ number_format($booking->amount_paid, 0, ',', '.') }}</span>
            </div>

            @if($booking->remaining_balance > 0)
                <div class="flex justify-between items-center pt-2 border-t border-slate-200/60 text-slate-600">
                    <span>Sisa Tagihan:</span>
                    <span class="font-mono font-bold text-slate-900">Rp {{ number_format($booking->remaining_balance, 0, ',', '.') }}</span>
                </div>
            @endif
        </div>

        <!-- Action CTAs -->
        <div class="space-y-2.5 pt-1">
            <!-- WhatsApp Confirmation CTA -->
            <a href="{{ $whatsappUrl }}" target="_blank"
               class="flex items-center justify-center gap-2 w-full py-3.5 bg-brand-600 hover:bg-brand-700 active:scale-[0.99] text-white font-bold rounded-xl text-xs sm:text-sm tracking-wide transition shadow-pill cursor-pointer">
                <svg class="w-[18px] h-[18px] fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                </svg>
                <span>Konfirmasi via WhatsApp</span>
            </a>

            <!-- Download Official PDF Receipt -->
            <a href="{{ route('booking.receipt', $booking->invoice_number) }}"
               class="flex items-center justify-center gap-2 w-full py-3 bg-white border border-slate-200 hover:bg-slate-50 active:scale-[0.99] text-slate-700 font-semibold rounded-xl text-xs transition cursor-pointer">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Unduh Kwitansi PDF</span>
            </a>
        </div>

        <p class="text-[11px] text-slate-400 leading-relaxed">
            Tim keuangan kami akan memverifikasi bukti transfer dalam waktu 1x24 jam. Jadwal Anda akan resmi terkunci di kalender utama setelah diverifikasi.
        </p>

    </div>

</body>
</html>
