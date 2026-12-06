<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BookingSettledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
        $this->booking->loadMissing(['package', 'addons']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Kuitansi Pelunasan #{$this->booking->invoice_number} — NK Barokah Tenda",
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $isSewaAlat = $booking->event_type === 'sewa_alat';

        $tentSpecs = [];
        if (!$isSewaAlat) {
            if ($booking->effective_tent_size) {
                $tentSpecs[] = 'Ukuran: ' . $booking->effective_tent_size;
            }
            if ($booking->tent_color_theme && $booking->tent_color_theme !== '-') {
                $tentSpecs[] = 'Tema Kain: ' . $booking->tent_color_theme;
            }
        }

        $closingNote = match ($booking->event_type) {
            'pernikahan' => 'Keluarga besar NK Barokah Tenda mengucapkan selamat menempuh hidup baru, semoga menjadi keluarga yang sakinah, mawaddah, warahmah.',
            'lamaran'    => 'Selamat atas acara lamarannya, semoga dilancarkan hingga hari pernikahan nanti. Terima kasih telah mempercayakan NK Barokah Tenda.',
            'khitanan'   => 'Semoga ananda menjadi anak yang sholeh, sehat, dan berbakti kepada kedua orang tua.',
            default      => 'Terima kasih telah mempercayakan kebutuhan tenda dan perlengkapan acara Anda kepada NK Barokah Tenda.',
        };

        $rawWa = preg_replace('/[^\d]/', '', (string) Setting::get('admin_whatsapp', '6282255969313'));
        $waLinkNumber = str_starts_with($rawWa, '0') ? '62' . substr($rawWa, 1) : $rawWa;
        $displayWa = str_starts_with($waLinkNumber, '62') ? '0' . substr($waLinkNumber, 2) : $waLinkNumber;

        return new Content(
            view: 'emails.booking-settled',
            with: [
                'booking'          => $booking,
                'isSewaAlat'       => $isSewaAlat,
                'tentSpecsText'    => implode(' · ', $tentSpecs),
                'settledAtLabel'   => now()->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB',
                'closingNote'      => $closingNote,
                'receiptUrl'       => route('booking.receipt', $booking->invoice_number),
                'adminWaUrl'       => "https://wa.me/{$waLinkNumber}",
                'displayWa'        => $displayWa,
                'warehouseAddress' => Setting::get('warehouse_address', 'Jl. K.H. Ahmad Dahlan, RT 04 / RW 01, Slawi Kulon, Kec. Slawi, Kab. Tegal'),
            ],
        );
    }

    /**
     * Lampirkan Kuitansi Pelunasan PDF resmi (dengan stempel LUNAS).
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        try {
            $booking = $this->booking;
            $booking->loadMissing(['package', 'addons']);

            $pdfBinary = Pdf::loadView('pdf.receipt', compact('booking'))
                ->setPaper('a4', 'portrait')
                ->output();

            $safeInvoice = str_replace(['/', '\\'], '-', $booking->invoice_number);

            return [
                Attachment::fromData(fn () => $pdfBinary, "Kuitansi-Lunas-{$safeInvoice}.pdf")
                    ->withMime('application/pdf'),
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal melampirkan PDF pada BookingSettledMail; mengirim email tanpa lampiran.', [
                'booking_id' => $this->booking->id,
                'error'      => $e->getMessage(),
            ]);

            return [];
        }
    }
}
