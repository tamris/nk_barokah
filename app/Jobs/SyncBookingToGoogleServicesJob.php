<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Models\Setting;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class SyncBookingToGoogleServicesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = 60; // retry delay 60 detik jika network gagal

    public function __construct(public Booking $booking) {}

    public function handle(): void
    {
        $this->booking->loadMissing(['package', 'addons']);

        $credentialsPath = storage_path('app/google/service-account.json');

        if (!file_exists($credentialsPath)) {
            $jsonFiles = glob(storage_path('app/google/*.json'));
            if (!empty($jsonFiles)) {
                $credentialsPath = $jsonFiles[0];
            } else {
                Log::warning('Google Service Account credentials file not found in storage/app/google. Skipping Google Sync for Booking #' . $this->booking->invoice_number);
                return;
            }
        }

        $client = new Client();
        $client->setAuthConfig($credentialsPath);
        $client->addScope([
            Sheets::SPREADSHEETS,
            Calendar::CALENDAR
        ]);

        $sheetId = Setting::get('google_sheet_id', config('services.google.sheet_id'));
        if (!empty($sheetId)) {
            $this->syncToGoogleSheets($client, $sheetId);
        } else {
            Log::info('Google Sheet ID not configured. Skipping Google Sheets sync.');
        }

        $calendarId = Setting::get('google_calendar_id', config('services.google.calendar_id'));
        if (!empty($calendarId)) {
            $this->syncToGoogleCalendar($client, $calendarId);
        } else {
            Log::info('Google Calendar ID not configured. Skipping Google Calendar sync.');
        }
    }

    protected function syncToGoogleSheets(Client $client, ?string $spreadsheetId = null): void
    {
        try {
            $service = new Sheets($client);
            $spreadsheetId = $spreadsheetId ?: Setting::get('google_sheet_id', config('services.google.sheet_id'));
            $sheetName = config('services.google.sheet_name', 'Sheet1');
            $range = "{$sheetName}!A:L";

            $addonsSummary = $this->booking->addons->map(function ($addon) {
                return "{$addon->addon_name} ({$addon->quantity}x)";
            })->implode(', ');

            if (empty($addonsSummary)) {
                $addonsSummary = '-';
            }

            // Menyesuaikan persis dengan opsi Data Validation (Dropdown Chips) di Google Sheets:
            // 1. "Menunggu Pembayaran" (Kuning) -> saat klien booking & menunggu verifikasi owner
            // 2. "DP" (Biru) -> saat terverifikasi pembayaran DP & masih ada sisa tagihan
            // 3. "Lunas" (Hijau) -> saat lunas / selesai
            // 4. "Batal" (Merah) -> saat pesanan ditolak
            $statusDropdown = match ($this->booking->status) {
                'pending_verification'   => 'Menunggu Pembayaran',
                'rejected'               => 'Batal',
                'confirmed', 'completed' => ($this->booking->remaining_balance > 0 && $this->booking->payment_type === 'dp') ? 'DP' : 'Lunas',
                default                  => 'Menunggu Pembayaran',
            };

            $values = [
                [
                    $this->booking->created_at ? $this->booking->created_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                    $this->booking->invoice_number,
                    $this->booking->customer_name,
                    $this->booking->customer_phone,
                    $this->booking->formatted_event_date,
                    $this->booking->package_name,
                    $addonsSummary,
                    (float) $this->booking->grand_total,
                    (float) $this->booking->amount_paid,
                    (float) $this->booking->remaining_balance,
                    $statusDropdown,
                    asset('storage/' . $this->booking->payment_proof_path)
                ]
            ];

            $body = new Sheets\ValueRange(['values' => $values]);
            $params = ['valueInputOption' => 'USER_ENTERED'];

            // 1. Ambil data kolom B (No Invoice) untuk mencari apakah invoice ini sudah pernah dicatat sebelumnya
            $searchRange = "{$sheetName}!B:B";
            $response = $service->spreadsheets_values->get($spreadsheetId, $searchRange);
            $existingRows = $response->getValues() ?? [];

            $matchedRowIndex = null;
            $duplicateIndices = [];

            foreach ($existingRows as $index => $row) {
                if (!empty($row[0]) && trim($row[0]) === $this->booking->invoice_number) {
                    $sheetRowNumber = $index + 1; // Baris ke-N di Google Sheets (1-based index)
                    if ($matchedRowIndex === null) {
                        $matchedRowIndex = $sheetRowNumber;
                    } else {
                        $duplicateIndices[] = $sheetRowNumber;
                    }
                }
            }

            // Dapatkan sheet numeric ID (untuk menghapus baris duplikat jika ada)
            $sheetNumericId = 0;
            try {
                $spreadsheetInfo = $service->spreadsheets->get($spreadsheetId);
                foreach ($spreadsheetInfo->getSheets() as $sheet) {
                    if ($sheet->getProperties()->getTitle() === $sheetName) {
                        $sheetNumericId = $sheet->getProperties()->getSheetId();
                        break;
                    }
                }
            } catch (\Exception $e) {
                // Ignore jika gagal mendapatkan numeric ID
            }

            if ($matchedRowIndex !== null) {
                // UPDATE BARIS YANG SUDAH ADA (TIDAK MEMBUAT BARIS BARU)
                $updateRange = "{$sheetName}!A{$matchedRowIndex}:L{$matchedRowIndex}";
                $service->spreadsheets_values->update($spreadsheetId, $updateRange, $body, $params);

                // Hapus baris duplikat yang sebelumnya sempat terbuat (jika ada)
                if (!empty($duplicateIndices)) {
                    rsort($duplicateIndices);
                    $requests = [];
                    foreach ($duplicateIndices as $dupRow) {
                        $requests[] = new Sheets\Request([
                            'deleteDimension' => [
                                'range' => [
                                    'sheetId'    => $sheetNumericId,
                                    'dimension'  => 'ROWS',
                                    'startIndex' => $dupRow - 1, // 0-based
                                    'endIndex'   => $dupRow,
                                ]
                            ]
                        ]);
                    }

                    try {
                        $batchRequest = new Sheets\BatchUpdateSpreadsheetRequest(['requests' => $requests]);
                        $service->spreadsheets->batchUpdate($spreadsheetId, $batchRequest);
                    } catch (\Exception $e) {
                        foreach ($duplicateIndices as $dupRow) {
                            $service->spreadsheets_values->clear($spreadsheetId, "{$sheetName}!A{$dupRow}:L{$dupRow}", new Sheets\ClearValuesRequest());
                        }
                    }
                }
            } else {
                // Tambahkan baris baru HANYA jika invoice ini memang belum ada
                $appendRange = "{$sheetName}!A:L";
                $service->spreadsheets_values->append($spreadsheetId, $appendRange, $body, $params);
            }

            $this->booking->update(['synced_to_sheets' => true]);
        } catch (\Exception $e) {
            Log::error('Google Sheets Sync Failed: ' . $e->getMessage(), ['booking_id' => $this->booking->id]);

            // Pada QUEUE_CONNECTION=sync (lokal / shared hosting), jangan gagalkan request booking/admin dengan 500
            if (config('queue.default') !== 'sync') {
                throw $e;
            }
        }
    }

    /**
     * Bangun daftar agenda Google Calendar (Hari H, Pasang, Bongkar, dan Survei)
     * khusus untuk pesanan berstatus confirmed / completed.
     *
     * @return array<string, array{summary: string, description: string, location: string, start: string, end: string, color_id: string}|null>
     */
    public function buildCalendarEventsPayload(): array
    {
        $booking = $this->booking;
        $booking->loadMissing(['package', 'addons']);

        if (!in_array($booking->status, ['confirmed', 'completed'], true)) {
            return [
                'google_calendar_event_id'          => null,
                'google_calendar_setup_event_id'    => null,
                'google_calendar_teardown_event_id' => null,
                'google_calendar_survey_event_id'   => null,
            ];
        }

        $isSewaAlat = $booking->event_type === 'sewa_alat';
        $prefix = $booking->status === 'completed' ? '[SELESAI]' : '[CONFIRMED]';
        $payType = strtoupper((string) $booking->payment_type);
        $location = trim((string) ($booking->venue_address ?? ''));
        $landmark = trim((string) ($booking->address_landmark ?? ''));
        $addressLine = $location !== '' ? $location : '-';
        if ($landmark !== '' && $landmark !== '-') {
            $addressLine .= " (Patokan: {$landmark})";
        }

        $groupedAddonsText = $booking->addons
            ->groupBy('addon_name')
            ->map(fn ($group, $name) => "- {$name}: " . $group->sum('quantity') . ' unit')
            ->implode("\n");
        if ($groupedAddonsText === '') {
            $groupedAddonsText = '- Tidak ada item tambahan';
        }

        $tentSpecLines = '';
        if (!$isSewaAlat) {
            if ($booking->effective_tent_size) {
                $tentSpecLines .= "Ukuran Tenda: {$booking->effective_tent_size}\n";
            }
            if ($booking->tent_color_theme && $booking->tent_color_theme !== '-') {
                $tentSpecLines .= "Tema Kain: {$booking->tent_color_theme}\n";
            }
        }

        $opsNotes = trim((string) ($booking->operational_notes ?? ''));
        $opsNotesLine = $opsNotes !== '' ? "Catatan Kru: {$opsNotes}\n" : '';

        // 1. HARI H ACARA (Hijau / Basil colorId = 10)
        $eventStart = Carbon::parse($booking->event_date)->startOfDay();
        $eventEnd = $booking->event_end_date
            ? Carbon::parse($booking->event_end_date)->startOfDay()
            : $eventStart->copy();

        $eventDescription = "No. Invoice: #{$booking->invoice_number}\n"
            . "Jenis Layanan: {$booking->event_type_label}\n"
            . "Paket: {$booking->package_name}\n"
            . $tentSpecLines
            . "Lokasi: {$addressLine}\n"
            . "Item Tambahan:\n{$groupedAddonsText}\n\n"
            . $opsNotesLine
            . "Grand Total: Rp " . number_format((float) $booking->grand_total, 0, ',', '.') . "\n"
            . "Dibayar: Rp " . number_format((float) $booking->amount_paid, 0, ',', '.') . "\n"
            . "Sisa Tagihan: Rp " . number_format((float) $booking->remaining_balance, 0, ',', '.') . "\n"
            . "Kontak WA: {$booking->customer_phone}";

        if (!empty($booking->payment_proof_path)) {
            $eventDescription .= "\nBukti Transfer: " . asset('storage/' . $booking->payment_proof_path);
        }

        // 2. PASANG / ANTAR ALAT (Biru / Peacock colorId = 7)
        $setupDate = $booking->effective_setup_date->copy()->startOfDay();
        $setupPrefix = $isSewaAlat ? '[ANTAR ALAT]' : '[PASANG]';
        $setupDescription = "No. Invoice: #{$booking->invoice_number}\n"
            . "Jadwal Acara: {$booking->formatted_event_date}\n"
            . "Jenis Layanan: {$booking->event_type_label}\n"
            . "Paket: {$booking->package_name}\n"
            . $tentSpecLines
            . "Lokasi: {$addressLine}\n"
            . "Daftar Item:\n{$groupedAddonsText}\n\n"
            . $opsNotesLine
            . "Kontak Klien: {$booking->customer_phone}";

        // 3. BONGKAR / AMBIL ALAT (Oranye / Tangerine colorId = 6)
        $teardownDate = $eventEnd->copy()->addDay();
        $teardownPrefix = $isSewaAlat ? '[AMBIL ALAT]' : '[BONGKAR]';
        $settlementNote = (float) $booking->remaining_balance > 0
            ? "Batas Pelunasan H+1 — Sisa Tagihan: Rp " . number_format((float) $booking->remaining_balance, 0, ',', '.')
            : 'Status Pembayaran: LUNAS (100%)';

        $teardownDescription = "No. Invoice: #{$booking->invoice_number}\n"
            . "Jadwal Acara: {$booking->formatted_event_date}\n"
            . "Paket: {$booking->package_name}\n"
            . $tentSpecLines
            . "Lokasi: {$addressLine}\n"
            . "Item Diambil Kembali:\n{$groupedAddonsText}\n\n"
            . $opsNotesLine
            . "{$settlementNote}\n"
            . "Kontak Klien: {$booking->customer_phone}";

        // 4. SURVEI LOKASI (Ungu / Grape colorId = 3, Sage colorId = 2 jika selesai)
        $surveyPayload = null;
        if ($booking->survey_requested && $booking->survey_date) {
            $surveyDate = Carbon::parse($booking->survey_date)->startOfDay();
            $slotLabel = match ($booking->survey_time_slot) {
                'morning'   => 'Pagi 09:00-12:00',
                'afternoon' => 'Siang 13:00-17:00',
                default     => 'Fleksibel',
            };
            $isSurveyDone = $booking->survey_status === 'completed';
            $surveyPrefix = $isSurveyDone ? '[SURVEI SELESAI]' : '[SURVEI]';
            $surveyNotes = trim((string) ($booking->survey_notes ?? ''));

            $surveyDescription = "No. Invoice: #{$booking->invoice_number}\n"
                . "Waktu Survei: {$slotLabel}\n"
                . "Rencana Acara: {$booking->formatted_event_date} ({$booking->event_type_label})\n"
                . "Paket: {$booking->package_name}\n"
                . "Lokasi: {$addressLine}\n"
                . ($surveyNotes !== '' ? "Catatan Survei: {$surveyNotes}\n" : '')
                . "Kontak Klien: {$booking->customer_phone}";

            $surveyPayload = [
                'summary'     => "{$surveyPrefix} {$booking->customer_name} ({$slotLabel})",
                'description' => $surveyDescription,
                'location'    => $location,
                'start'       => $surveyDate->toDateString(),
                'end'         => $surveyDate->copy()->addDay()->toDateString(),
                'color_id'    => $isSurveyDone ? '2' : '3',
            ];
        }

        return [
            'google_calendar_event_id' => [
                'summary'     => "{$prefix} [{$payType}] {$booking->event_type_label}: {$booking->customer_name}",
                'description' => $eventDescription,
                'location'    => $location,
                'start'       => $eventStart->toDateString(),
                'end'         => $eventEnd->copy()->addDay()->toDateString(),
                'color_id'    => '10',
            ],
            'google_calendar_setup_event_id' => [
                'summary'     => "{$setupPrefix} {$booking->customer_name} — {$booking->package_name}",
                'description' => $setupDescription,
                'location'    => $location,
                'start'       => $setupDate->toDateString(),
                'end'         => $setupDate->copy()->addDay()->toDateString(),
                'color_id'    => '7',
            ],
            'google_calendar_teardown_event_id' => [
                'summary'     => "{$teardownPrefix} {$booking->customer_name} — {$booking->package_name}",
                'description' => $teardownDescription,
                'location'    => $location,
                'start'       => $teardownDate->toDateString(),
                'end'         => $teardownDate->copy()->addDay()->toDateString(),
                'color_id'    => '6',
            ],
            'google_calendar_survey_event_id' => $surveyPayload,
        ];
    }

    protected function syncToGoogleCalendar(Client $client, ?string $calendarId = null): void
    {
        try {
            $service = new Calendar($client);
            $calendarId = $calendarId ?: Setting::get('google_calendar_id', config('services.google.calendar_id'));

            $payloads = $this->buildCalendarEventsPayload();

            foreach ($payloads as $column => $data) {
                if (!Schema::hasColumn('bookings', $column)) {
                    continue;
                }

                if ($data === null) {
                    $this->deleteCalendarEventIfPresent($service, $calendarId, $column);
                    continue;
                }

                $event = new Event([
                    'summary'     => $data['summary'],
                    'description' => $data['description'],
                    'location'    => $data['location'],
                    'colorId'     => $data['color_id'],
                    'start'       => new EventDateTime(['date' => $data['start']]),
                    'end'         => new EventDateTime(['date' => $data['end']]),
                ]);

                $this->upsertCalendarEvent($service, $calendarId, $column, $event);
            }
        } catch (\Exception $e) {
            Log::error('Google Calendar Sync Failed: ' . $e->getMessage(), ['booking_id' => $this->booking->id]);

            // Pada QUEUE_CONNECTION=sync (lokal / shared hosting), jangan gagalkan request booking/admin dengan 500
            if (config('queue.default') !== 'sync') {
                throw $e;
            }
        }
    }

    protected function upsertCalendarEvent(Calendar $service, string $calendarId, string $column, Event $event): void
    {
        $existingEventId = $this->booking->{$column};

        if (!empty($existingEventId)) {
            try {
                $service->events->patch($calendarId, $existingEventId, $event);
                return;
            } catch (\Google\Service\Exception $ge) {
                if (!in_array((int) $ge->getCode(), [404, 410], true)) {
                    throw $ge;
                }
            }
        }

        $createdEvent = $service->events->insert($calendarId, $event);
        $this->booking->update([$column => $createdEvent->getId()]);
    }

    protected function deleteCalendarEventIfPresent(Calendar $service, string $calendarId, string $column): void
    {
        $existingEventId = $this->booking->{$column};
        if (empty($existingEventId)) {
            return;
        }

        try {
            $service->events->delete($calendarId, $existingEventId);
        } catch (\Google\Service\Exception $ge) {
            if (!in_array((int) $ge->getCode(), [404, 410], true)) {
                throw $ge;
            }
        }

        $this->booking->update([$column => null]);
    }
}

