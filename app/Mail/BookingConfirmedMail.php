<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BookingConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
        $this->booking->loadMissing(['package', 'addons']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Konfirmasi Reservasi #{$this->booking->invoice_number} — NK Barokah Tenda",
        );
    }

    public function content(): Content
    {
        $booking = $this->booking;
        $isSewaAlat = $booking->event_type === 'sewa_alat';
        $isPaid = (float) $booking->remaining_balance <= 0 || strtolower((string) $booking->payment_type) === 'lunas';
        $isTempoUnpaid = !$isPaid && (float) $booking->amount_paid <= 0;

        $eventEndDate = $booking->event_end_date
            ? Carbon::parse($booking->event_end_date)
            : Carbon::parse($booking->event_date);

        $setupDateLabel = $booking->effective_setup_date->copy()->locale('id')->isoFormat('dddd, D MMMM Y');
        $teardownDateLabel = $eventEndDate->copy()->addDay()->locale('id')->isoFormat('dddd, D MMMM Y');
        $dueDateLabel = $eventEndDate->copy()->addDay()->locale('id')->isoFormat('D MMMM Y');

        $tentSpecs = [];
        if (!$isSewaAlat) {
            if ($booking->effective_tent_size) {
                $tentSpecs[] = 'Ukuran: ' . $booking->effective_tent_size;
            }
            if ($booking->tent_color_theme && $booking->tent_color_theme !== '-') {
                $tentSpecs[] = 'Tema Kain: ' . $booking->tent_color_theme;
            }
        }

        $surveyLabel = null;
        if ($booking->survey_requested && $booking->survey_date) {
            $slot = match ($booking->survey_time_slot) {
                'morning'   => 'Pagi (09:00 - 12:00)',
                'afternoon' => 'Siang-Sore (13:00 - 17:00)',
                'flexible'  => 'Fleksibel',
                default     => $booking->survey_time_slot ?: 'Fleksibel',
            };
            $surveyLabel = Carbon::parse($booking->survey_date)->locale('id')->isoFormat('dddd, D MMMM Y') . " ({$slot})";
        }

        $rawWa = preg_replace('/[^\d]/', '', (string) Setting::get('admin_whatsapp', '6282255969313'));
        $waLinkNumber = str_starts_with($rawWa, '0') ? '62' . substr($rawWa, 1) : $rawWa;
        $displayWa = str_starts_with($waLinkNumber, '62') ? '0' . substr($waLinkNumber, 2) : $waLinkNumber;

        return new Content(
            view: 'emails.booking-confirmed',
            with: [
                'booking'           => $booking,
                'isSewaAlat'        => $isSewaAlat,
                'isPaid'            => $isPaid,
                'isTempoUnpaid'     => $isTempoUnpaid,
                'setupDateLabel'    => $setupDateLabel,
                'teardownDateLabel' => $teardownDateLabel,
                'dueDateLabel'      => $dueDateLabel,
                'tentSpecsText'     => implode(' · ', $tentSpecs),
                'surveyLabel'       => $surveyLabel,
                'receiptUrl'        => route('booking.receipt', $booking->invoice_number),
                'adminWaUrl'        => "https://wa.me/{$waLinkNumber}",
                'displayWa'         => $displayWa,
                'warehouseAddress'  => Setting::get('warehouse_address', 'Jl. K.H. Ahmad Dahlan, RT 04 / RW 01, Slawi Kulon, Kec. Slawi, Kab. Tegal'),
                'bcaNumber'         => Setting::get('bca_account_number', '3620648107'),
                'bcaName'           => Setting::get('bca_account_name', 'EZZU RAKHMAT FIRDAUS'),
                'briNumber'         => Setting::get('bri_account_number', '344301026581532'),
                'briName'           => Setting::get('bri_account_name', 'EZZU RAKHMAT FIRDAUS'),
            ],
        );
    }

    /**
     * Lampirkan Invoice PDF resmi secara otomatis.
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
                Attachment::fromData(fn () => $pdfBinary, "Invoice-{$safeInvoice}.pdf")
                    ->withMime('application/pdf'),
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal melampirkan PDF pada BookingConfirmedMail; mengirim email tanpa lampiran.', [
                'booking_id' => $this->booking->id,
                'error'      => $e->getMessage(),
            ]);

            return [];
        }
    }
}
