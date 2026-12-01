<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi Pelunasan #{{ $booking->invoice_number }} — NK Barokah Tenda</title>
</head>
<body style="margin: 0; padding: 0; background-color: #FFFFFF; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #111827; -webkit-font-smoothing: antialiased;">
@php
    $logoPath = public_path('images/logo-invoice.png');
    if (!file_exists($logoPath)) {
        $logoPath = public_path('images/logo.png');
    }
    $logoSrc = file_exists($logoPath)
        ? (isset($message) ? $message->embed($logoPath) : asset('images/' . basename($logoPath)))
        : null;
@endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #FFFFFF;">
        <tr>
            <td align="center" style="padding: 36px 20px 44px 20px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 540px; text-align: left;">

                    <!-- HEADER: LOGO INVOICE + NO. INVOICE -->
                    <tr>
                        <td style="padding-bottom: 24px; border-bottom: 1px solid #E5E7EB;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="vertical-align: middle;">
                                        @if($logoSrc)
                                            <img src="{{ $logoSrc }}" alt="NK Barokah Persewaan Tenda" height="36" style="display: block; height: 36px; width: auto; border: 0;">
                                        @else
                                            <span style="font-size: 15px; font-weight: 700; letter-spacing: 0.6px; color: #111827;">NK BAROKAH TENDA</span>
                                        @endif
                                    </td>
                                    <td align="right" style="vertical-align: middle; font-size: 12px; color: #6B7280; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;">
                                        #{{ $booking->invoice_number }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- OPENING -->
                    <tr>
                        <td style="padding: 28px 0 24px 0;">
                            <h1 style="margin: 0 0 12px 0; font-size: 20px; font-weight: 700; color: #111827; letter-spacing: -0.2px; line-height: 1.3;">
                                Pembayaran Lunas
                            </h1>
                            <p style="margin: 0; font-size: 14px; line-height: 1.65; color: #374151;">
                                Halo Kak <strong style="color: #111827;">{{ $booking->customer_name }}</strong>, terima kasih. Pembayaran pelunasan Anda telah kami terima dan tercatat <strong style="color: #045D56;">LUNAS (100%)</strong>. Kuitansi pelunasan resmi dalam format PDF sudah terlampir pada email ini.
                            </p>
                        </td>
                    </tr>

                    <!-- RINCIAN PESANAN -->
                    <tr>
                        <td style="padding-bottom: 20px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 13.5px; border-top: 1px solid #E5E7EB;">
                                <tr>
                                    <td style="padding: 10px 0; color: #6B7280; border-bottom: 1px solid #F3F4F6; width: 38%;">Layanan</td>
                                    <td style="padding: 10px 0; color: #111827; font-weight: 500; text-align: right; border-bottom: 1px solid #F3F4F6;">{{ $booking->event_type_label }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; color: #6B7280; border-bottom: 1px solid #F3F4F6; vertical-align: top;">{{ $isSewaAlat ? 'Jenis Sewa' : 'Paket' }}</td>
                                    <td style="padding: 10px 0; color: #111827; font-weight: 500; text-align: right; border-bottom: 1px solid #F3F4F6;">
                                        {{ $booking->package_name }}
                                        @if($tentSpecsText !== '')
                                            <div style="font-size: 12px; color: #6B7280; font-weight: 400; margin-top: 2px;">{{ $tentSpecsText }}</div>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; color: #6B7280; border-bottom: 1px solid #F3F4F6;">{{ $isSewaAlat ? 'Tanggal Pemakaian' : 'Tanggal Acara' }}</td>
                                    <td style="padding: 10px 0; color: #111827; font-weight: 600; text-align: right; border-bottom: 1px solid #F3F4F6;">{{ $booking->formatted_event_date }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; color: #6B7280; border-bottom: 1px solid #F3F4F6;">Tercatat Lunas</td>
                                    <td style="padding: 10px 0; color: #374151; text-align: right; border-bottom: 1px solid #F3F4F6;">{{ $settledAtLabel }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- RINGKASAN PEMBAYARAN -->
                    <tr>
                        <td style="padding-bottom: 24px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 13.5px;">
                                <tr>
                                    <td style="padding: 6px 0; color: #6B7280;">Total Tagihan</td>
                                    <td style="padding: 6px 0; color: #111827; text-align: right; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;">Rp {{ number_format((float) $booking->grand_total, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: #6B7280;">Total Terbayar</td>
                                    <td style="padding: 6px 0; color: #111827; text-align: right; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;">Rp {{ number_format((float) $booking->amount_paid, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 0 4px 0; color: #111827; font-weight: 700; border-top: 1px solid #E5E7EB;">Status Pembayaran</td>
                                    <td style="padding: 12px 0 4px 0; font-weight: 700; text-align: right; border-top: 1px solid #E5E7EB; color: #045D56; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;">
                                        LUNAS (100%)
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 14px 0 0 0; font-size: 13px; line-height: 1.65; color: #6B7280;">
                                {{ $closingNote }}
                            </p>
                        </td>
                    </tr>

                    <!-- ACTIONS -->
                    <tr>
                        <td style="padding-bottom: 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="padding-right: 16px;">
                                        <a href="{{ $receiptUrl }}" target="_blank" style="display: inline-block; background-color: #045D56; color: #FFFFFF; text-decoration: none; font-size: 13px; font-weight: 600; padding: 10px 18px; border-radius: 6px;">
                                            Unduh Kuitansi PDF
                                        </a>
                                    </td>
                                    <td style="vertical-align: middle;">
                                        <a href="{{ $adminWaUrl }}" target="_blank" style="color: #374151; text-decoration: underline; font-size: 13px; font-weight: 500;">
                                            Hubungi via WhatsApp
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="padding-top: 20px; border-top: 1px solid #E5E7EB; font-size: 12px; line-height: 1.6; color: #9CA3AF;">
                            <strong style="color: #6B7280; font-weight: 600;">NK Barokah Persewaan Tenda</strong><br>
                            {{ $warehouseAddress }}<br>
                            WhatsApp: {{ $displayWa }}
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
