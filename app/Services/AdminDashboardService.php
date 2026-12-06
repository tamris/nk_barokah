<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingCrewWage;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardService
{
    /**
     * Ultra-lightweight fingerprint of transactional data for live polling.
     * Avoids hydrating models when nothing has changed since the client's last sync.
     */
    public function computeSyncSignature(bool $isOwner = true): string
    {
        $bookingsQuery = DB::table('bookings');
        if (!$isOwner) {
            $bookingsQuery->whereIn('status', ['confirmed', 'completed']);
        }
        $bookingStats = $bookingsQuery->selectRaw('COUNT(*) as cnt, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_upd')->first();

        $parts = [
            $isOwner ? 'owner' : 'staff',
            (string) ($bookingStats->cnt ?? 0),
            (string) ($bookingStats->max_id ?? 0),
            (string) ($bookingStats->max_upd ?? ''),
        ];

        if ($isOwner) {
            if (Schema::hasTable('booking_crew_wages')) {
                $wageStats = DB::table('booking_crew_wages')
                    ->selectRaw('COUNT(*) as cnt, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_upd')
                    ->first();
                $parts[] = 'w:' . ($wageStats->cnt ?? 0) . ':' . ($wageStats->max_id ?? 0) . ':' . ($wageStats->max_upd ?? '');
            }

            if (Schema::hasTable('cash_flow_entries')) {
                $cfStats = DB::table('cash_flow_entries')
                    ->selectRaw('COUNT(*) as cnt, COALESCE(MAX(id), 0) as max_id, MAX(updated_at) as max_upd')
                    ->first();
                $parts[] = 'cf:' . ($cfStats->cnt ?? 0) . ':' . ($cfStats->max_id ?? 0) . ':' . ($cfStats->max_upd ?? '');
            }
        }

        return sha1(implode('|', $parts));
    }

    public function getDashboardData(bool $isOwner = true): array
    {
        Carbon::setLocale(app()->getLocale());

        $hasCrewWageTables = Schema::hasTable('booking_crew_wages');

        $relations = ['package', 'addons'];
        if ($isOwner && $hasCrewWageTables) {
            $relations[] = 'crewWages';
        }

        $bookingsQuery = Booking::with($relations)
            ->orderByDesc('created_at');

        // Field Coordinator only sees confirmed & completed bookings (hide Inquiry & Cancelled)
        if (!$isOwner) {
            $bookingsQuery->whereIn('status', ['confirmed', 'completed']);
        }

        $allBookings = $bookingsQuery->get();

        $packages = Package::withCount('bookings')
            ->whereNotIn('slug', ['custom-alat-saja', 'custom-paket-vendor'])
            ->where('base_price', '>', 0)
            ->orderByDesc('is_public')
            ->orderBy('base_price')
            ->get();

        $addons = Addon::withCount('bookingAddons')
            ->orderBy('category')
            ->orderBy('name')
            ->get();
        $today = Carbon::today();

        $cashFlowPayload = $isOwner
            ? app(CashFlowService::class)->buildReport('all', null, null, $allBookings)
            : null;

        return [
            'bookingsPayload'  => $this->formatBookings($allBookings, $today, $isOwner && $hasCrewWageTables),
            'clientsPayload'   => $this->formatClients($allBookings),
            'packagesPayload'  => $this->formatPackages($packages),
            'addonsPayload'    => $this->formatAddons($addons),
            'crewWagesPayload' => ($isOwner && $hasCrewWageTables) ? $this->formatAllCrewWages($allBookings, app()->getLocale()) : collect(),
            'cashFlowPayload'  => $cashFlowPayload,
            'syncSignature'    => $this->computeSyncSignature($isOwner),
            'metrics'          => $this->calculateMetrics($allBookings, $today, $isOwner && $hasCrewWageTables),
            'initialCalYear'   => (int) $today->year,
            'initialCalMonth'  => (int) $today->month,
            'settings'         => Setting::getAll(),
            'staffAccount'     => User::where('role', User::ROLE_STAFF)->first(),
        ];
    }

    private function formatBookings(Collection $allBookings, Carbon $today, bool $includeCrewWages = false): Collection
    {
        $warehouseAddress = Setting::get('warehouse_address', 'NK Barokah Tenda Slawi Kulon');
        $locale = app()->getLocale();

        return $allBookings->map(function (Booking $b) use ($today, $warehouseAddress, $locale, $includeCrewWages) {
            $eventDate = Carbon::parse($b->event_date)->locale($locale);
            $eventEndDate = $b->event_end_date ? Carbon::parse($b->event_end_date)->locale($locale) : $eventDate->copy();
            $durationDays = max(1, (int) ($b->duration_days ?: ($eventDate->diffInDays($eventEndDate) + 1)));

            if ($durationDays > 1 && !$eventDate->isSameDay($eventEndDate)) {
                $dateFormatted = $eventDate->isoFormat('ddd, D MMM Y') . ' – ' . $eventEndDate->isoFormat('ddd, D MMM Y');
                if ($eventDate->year !== $eventEndDate->year) {
                    $dateShortFormatted = $eventDate->isoFormat('D MMM Y') . ' - ' . $eventEndDate->isoFormat('D MMM Y');
                } elseif ($eventDate->month === $eventEndDate->month) {
                    $dateShortFormatted = $eventDate->isoFormat('D') . ' - ' . $eventEndDate->isoFormat('D MMM Y');
                } else {
                    $dateShortFormatted = $eventDate->isoFormat('D MMM') . ' - ' . $eventEndDate->isoFormat('D MMM Y');
                }
            } else {
                $dateFormatted = $eventDate->isoFormat('dddd, D MMM Y');
                $dateShortFormatted = $eventDate->isoFormat('D MMM Y');
            }

            $bookingStatusMap = [
                'pending_verification' => 'Inquiry',
                'confirmed'            => 'Confirmed',
                'completed'            => 'Complete',
                'rejected'             => 'Cancelled',
            ];

            $bookingStatus = $bookingStatusMap[$b->status] ?? 'Inquiry';

            if ($b->status === 'rejected') {
                $invoiceStatus = 'Cancelled';
            } elseif ((float) $b->remaining_balance <= 0) {
                $invoiceStatus = 'Paid';
            } elseif ($b->status === 'pending_verification') {
                $invoiceStatus = 'Draft';
            } else {
                $invoiceStatus = ($b->status === 'completed' || $eventDate->copy()->startOfDay()->lt($today)) ? 'Overdue' : 'Sent';
            }

            $isPdf = $b->payment_proof_path
                ? strtolower(pathinfo($b->payment_proof_path, PATHINFO_EXTENSION)) === 'pdf'
                : false;

            $subtotalBeforeDiscount = (float) $b->package_price + (float) $b->addon_total_price + (float) $b->additional_day_charge + (float) ($b->transport_fee ?? 0);
            $discountAmount = (float) ($b->discount_amount ?? 0);
            $discountPercent = (float) ($b->discount_percent ?? 0);
            if ($discountPercent <= 0 && $discountAmount > 0 && $subtotalBeforeDiscount > 0) {
                $discountPercent = round(($discountAmount / $subtotalBeforeDiscount) * 100, 1);
            }

            $relativeDate = $this->formatRelativeDate($eventDate, $eventEndDate, $today);

            $crewWagesList = [];
            $crewWagesTotal = 0.0;
            $crewWagesPaidTotal = 0.0;
            $crewWagesUnpaidTotal = 0.0;
            if ($includeCrewWages) {
                $wagesCol = $b->relationLoaded('crewWages') ? $b->crewWages : collect();
                $crewWagesTotal = (float) $wagesCol->sum('subtotal');
                $crewWagesPaidTotal = (float) $wagesCol->where('is_paid', true)->sum('subtotal');
                $crewWagesUnpaidTotal = max(0.0, $crewWagesTotal - $crewWagesPaidTotal);
                $crewWagesList = $wagesCol->map(function (BookingCrewWage $w) use ($b, $locale) {
                    $fmtNum = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
                    $dimLabel = ($w->length_m && $w->width_m)
                        ? $fmtNum($w->length_m) . ' × ' . $fmtNum($w->width_m) . 'm'
                        : null;

                    return [
                        'id'                 => $w->id,
                        'wage_type_name'     => $w->wage_type_name,
                        'unit'               => $w->unit ?: 'm²',
                        'length_m'           => $w->length_m !== null ? (float) $w->length_m : null,
                        'width_m'            => $w->width_m !== null ? (float) $w->width_m : null,
                        'dimension_label'    => $dimLabel,
                        'meters'             => (float) $w->meters,
                        'meters_formatted'   => $fmtNum($w->meters) . ' ' . ($w->unit ?: 'm²'),
                        'rate_per_meter'     => (float) $w->rate_per_meter,
                        'rate_formatted'     => 'Rp ' . number_format((float) $w->rate_per_meter, 0, ',', '.'),
                        'subtotal'           => (float) $w->subtotal,
                        'subtotal_formatted' => 'Rp ' . number_format((float) $w->subtotal, 0, ',', '.'),
                        'notes'              => $w->notes ?: '',
                        'is_paid'            => (bool) $w->is_paid,
                        'paid_at_label'      => $w->paid_at
                            ? ($locale === 'id'
                                ? $w->paid_at->copy()->locale('id')->isoFormat('D MMM Y')
                                : $w->paid_at->format('M d, Y'))
                            : null,
                        'toggle_paid_url'    => route('admin.bookings.crew_wages.toggle_paid', ['id' => $b->id, 'wage_id' => $w->id]),
                        'delete_url'         => route('admin.bookings.crew_wages.delete', ['id' => $b->id, 'wage_id' => $w->id]),
                    ];
                })->values()->all();
            }
            $netAfterWages = (float) $b->grand_total - $crewWagesTotal;

            return [
                'id'                                 => $b->id,
                'code'                               => $b->invoice_number,
                'name'                               => $b->customer_name,
                'shortName'                          => explode(' ', trim($b->customer_name))[0] ?? $b->customer_name,
                'event_type'                         => $b->event_type ?: 'pernikahan',
                'event_type_label'                   => $b->event_type_label,
                'child_name'                         => $b->child_name ?: '',
                'email'                              => $b->customer_email ?: '-',
                'phone'                              => Booking::formatDisplayPhone($b->customer_phone),
                'service'                            => $b->package_name,
                'package_id'                         => $b->package_id,
                'package_price'                      => (float) $b->package_price,
                'package_price_formatted'            => 'Rp ' . number_format((float) $b->package_price, 0, ',', '.'),
                'is_custom_package'                  => (bool) $b->is_custom_package,
                'custom_package_details'             => (string) ($b->custom_package_details ?? ''),
                'effective_package_description'      => $b->effective_package_description,
                'addons'                             => $b->addons->map(fn ($a) => [
                    'id'            => $a->id,
                    'name'          => $a->addon_name,
                    'quantity'      => (int) $a->quantity,
                    'unit_price'    => 'Rp ' . number_format((float) $a->unit_price, 0, ',', '.'),
                    'subtotal'      => 'Rp ' . number_format((float) $a->subtotal, 0, ',', '.'),
                    'added_by_role' => $a->added_by_role,
                ])->values()->all(),
                'subtotal_before_discount'           => $subtotalBeforeDiscount,
                'subtotal_before_discount_formatted' => 'Rp ' . number_format($subtotalBeforeDiscount, 0, ',', '.'),
                'grand_total'                        => (float) $b->grand_total,
                'amount_paid'                        => (float) $b->amount_paid,
                'remaining_balance'                  => (float) $b->remaining_balance,
                'grand_total_formatted'              => 'Rp ' . number_format((float) $b->grand_total, 0, ',', '.'),
                'amount_paid_formatted'              => 'Rp ' . number_format((float) $b->amount_paid, 0, ',', '.'),
                'remaining_formatted'                => 'Rp ' . number_format((float) $b->remaining_balance, 0, ',', '.'),
                'payment_type'                       => strtoupper((string) $b->payment_type),
                'is_tempo_unpaid'                    => $b->status !== 'rejected' && (float) $b->amount_paid <= 0 && (float) $b->remaining_balance > 0,
                'raw_status'                         => $b->status,
                'dp_forfeited'                       => (bool) $b->dp_forfeited,
                'can_complete'                       => $b->status === 'confirmed' && $today->greaterThanOrEqualTo($eventEndDate->copy()->startOfDay()),
                'can_cancel'                         => $b->status === 'pending_verification' || ($b->status === 'confirmed' && (float) $b->remaining_balance > 0),
                'bookingStatus'                      => $bookingStatus,
                'invoiceStatus'                      => $invoiceStatus,
                'event_date_iso'                     => $eventDate->format('Y-m-d'),
                'event_end_date_iso'                 => $eventEndDate->format('Y-m-d'),
                'duration_days'                      => $durationDays,
                'additional_day_charge'              => (float) $b->additional_day_charge,
                'additional_day_charge_formatted'    => 'Rp ' . number_format((float) $b->additional_day_charge, 0, ',', '.'),
                'event_year'                         => (int) $eventDate->year,
                'event_month'                        => (int) $eventDate->month,
                'event_day'                          => (int) $eventDate->day,
                'date'                               => $dateFormatted,
                'date_short'                         => $dateShortFormatted,
                'formatted_event_date'               => $b->formatted_event_date,
                'time'                               => $locale === 'id' ? $b->created_at->format('H:i') : $b->created_at->format('h:i A'),
                'relative_date'                      => $relativeDate,
                'created_at_label'                   => $locale === 'id'
                    ? $b->created_at->copy()->locale('id')->isoFormat('D MMM Y · HH:mm')
                    : $b->created_at->format('M d, Y · h:i A'),
                'updated_at_label'                   => $locale === 'id'
                    ? $b->updated_at->copy()->locale('id')->isoFormat('D MMM Y · HH:mm')
                    : $b->updated_at->format('M d, Y · h:i A'),
                'payment_proof_url'                  => $b->payment_proof_path ? asset('storage/' . $b->payment_proof_path) : null,
                'is_proof_pdf'                       => $isPdf,
                'synced_to_sheets'                   => (bool) $b->synced_to_sheets,
                'google_calendar_synced'             => !empty($b->google_calendar_event_id),
                'whatsapp_url'                       => $b->whatsapp_url,
                'receipt_url'                        => route('booking.receipt', $b->invoice_number),
                'show_url'                           => route('admin.bookings.show', $b->id),
                'update_url'                         => route('admin.bookings.update', $b->id),
                'confirm_url'                        => route('admin.bookings.confirm', $b->id),
                'reject_url'                         => route('admin.bookings.reject', $b->id),
                'settle_url'                         => route('admin.bookings.settle', $b->id),
                'complete_url'                       => route('admin.bookings.complete', $b->id),
                'discount_url'                       => route('admin.bookings.discount', $b->id),
                'venue_address'                      => $b->venue_address ?: '-',
                'address_landmark'                   => $b->address_landmark ?: '-',
                'parents_name'                       => $b->parents_name ?: '-',
                'instagram_account'                  => $b->instagram_account ?: '-',
                'event_time'                         => $b->event_time ?: '-',
                'vendor_name'                        => $b->vendor_name ?: '',
                'discount_amount'                    => $discountAmount,
                'discount_percent'                   => $discountPercent,
                'discount_amount_formatted'          => 'Rp ' . number_format($discountAmount, 0, ',', '.'),
                'owner_discount'                     => (float) ($b->owner_discount ?? 0),
                'owner_discount_formatted'           => 'Rp ' . number_format((float) ($b->owner_discount ?? 0), 0, ',', '.'),
                'owner_discount_url'                 => route('admin.bookings.owner_discount', $b->id),
                'delivery_distance_km'               => (float) ($b->delivery_distance_km ?? 0),
                'transport_fee'                      => (float) ($b->transport_fee ?? 0),
                'transport_fee_formatted'            => 'Rp ' . number_format((float) ($b->transport_fee ?? 0), 0, ',', '.'),
                'transport_url'                      => route('admin.bookings.transport', $b->id),
                'maps_route_url'                     => 'https://www.google.com/maps/dir/?api=1&origin=' . urlencode($warehouseAddress) . '&destination=' . urlencode($b->venue_address ?? ''),
                'survey_requested'                   => (bool) $b->survey_requested,
                'survey_date'                        => $b->survey_date ? $b->survey_date->format('Y-m-d') : null,
                'survey_date_formatted'              => $b->survey_date ? $b->survey_date->copy()->locale($locale)->isoFormat('ddd, D MMM Y') : null,
                'survey_date_wa'                     => $b->survey_date ? $b->survey_date->copy()->locale('id')->isoFormat('dddd, D MMMM Y') : null,
                'survey_slot_wa'                     => match ($b->survey_time_slot) {
                    'morning'   => 'Pagi (09:00 - 12:00)',
                    'afternoon' => 'Siang (13:00 - 17:00)',
                    default     => 'Waktu Fleksibel',
                },
                'survey_time_slot'                   => $b->survey_time_slot,
                'survey_time_slot_label'             => match ($b->survey_time_slot) {
                    'morning'   => __('admin.survey_slots.morning'),
                    'afternoon' => __('admin.survey_slots.afternoon'),
                    'flexible'  => __('admin.survey_slots.flexible'),
                    default     => $b->survey_time_slot ?: __('admin.survey_slots.flexible'),
                },
                'survey_notes'                       => $b->survey_notes,
                'survey_status'                      => $b->survey_status ?? 'none',
                'survey_status_url'                  => route('admin.bookings.survey_status', $b->id),
                'vendor_mua'                         => $b->vendor_mua ?: '-',
                'vendor_decor'                       => $b->vendor_decor ?: '-',
                'vendor_photo_video'                 => $b->vendor_photo_video ?: '-',
                'vendor_mc_wo'                       => $b->vendor_mc_wo ?: '-',
                'tent_color_theme'                   => ($b->event_type === 'sewa_alat') ? '-' : ($b->tent_color_theme ?: '-'),
                'custom_tent_size'                   => ($b->event_type === 'sewa_alat') ? '-' : ($b->custom_tent_size ?: '-'),
                'effective_tent_size'                => $b->effective_tent_size ?: '-',
                'operational_notes'                  => $b->operational_notes ?: '',
                'job_source'                         => $b->job_source ?: ($b->vendor_name ?: 'Direct Client'),
                'setup_date_iso'                     => $b->effective_setup_date->format('Y-m-d'),
                'setup_date_formatted'               => $b->effective_setup_date->copy()->locale($locale)->isoFormat('ddd, D MMM Y'),
                'teardown_date_iso'                  => $eventEndDate->copy()->addDay()->format('Y-m-d'),
                'teardown_date_formatted'            => $eventEndDate->copy()->addDay()->locale($locale)->isoFormat('ddd, D MMM Y'),
                'is_custom_setup_date'               => !empty($b->setup_date),
                'spk_url'                            => route('admin.bookings.spk', $b->id),
                'operations_url'                     => route('admin.bookings.operations', $b->id),
                'crew_wages'                         => $crewWagesList,
                'crew_wages_total'                   => $crewWagesTotal,
                'crew_wages_total_formatted'         => 'Rp ' . number_format($crewWagesTotal, 0, ',', '.'),
                'crew_wages_paid_total'              => $crewWagesPaidTotal,
                'crew_wages_paid_formatted'          => 'Rp ' . number_format($crewWagesPaidTotal, 0, ',', '.'),
                'crew_wages_unpaid_total'            => $crewWagesUnpaidTotal,
                'crew_wages_unpaid_formatted'        => 'Rp ' . number_format($crewWagesUnpaidTotal, 0, ',', '.'),
                'net_after_wages'                    => $netAfterWages,
                'net_after_wages_formatted'          => 'Rp ' . number_format($netAfterWages, 0, ',', '.'),
                'crew_wages_store_url'               => $includeCrewWages ? route('admin.bookings.crew_wages.store', $b->id) : null,
                'avatar'                             => 'https://ui-avatars.com/api/?name=' . urlencode($b->customer_name) . '&background=E6F4F1&color=045D56&bold=true&size=128',
            ];
        })->values();
    }

    private function formatRelativeDate(Carbon $eventDate, ?Carbon $eventEndDate, Carbon $today): string
    {
        $eventStart = $eventDate->copy()->startOfDay();
        $todayStart = $today->copy()->startOfDay();
        $daysDiff = (int) $todayStart->diffInDays($eventStart, false);

        if ($eventDate->isToday()) {
            return __('admin.relative_date.today');
        }
        if ($eventEndDate && $today->between($eventStart, $eventEndDate->copy()->endOfDay())) {
            return __('admin.relative_date.ongoing');
        }
        if ($daysDiff === 1) {
            return __('admin.relative_date.day_from_now');
        }

        if ($daysDiff > 1) {
            if ($daysDiff < 14) {
                return __('admin.relative_date.days_from', ['count' => $daysDiff]);
            }
            if ($daysDiff < 30) {
                $weeks = (int) round($daysDiff / 7);
                return $weeks === 1
                    ? __('admin.relative_date.week_from')
                    : __('admin.relative_date.weeks_from', ['count' => $weeks]);
            }
            $months = (int) round($daysDiff / 30.416);
            if ($months < 12) {
                return $months === 1
                    ? __('admin.relative_date.month_from')
                    : __('admin.relative_date.months_from', ['count' => $months]);
            }
            $years = (int) round($daysDiff / 365);
            return $years === 1
                ? __('admin.relative_date.year_from')
                : __('admin.relative_date.years_from', ['count' => $years]);
        }

        $pastDays = abs($daysDiff);
        if ($pastDays === 1) {
            return __('admin.relative_date.day_ago');
        }
        if ($pastDays < 14) {
            return __('admin.relative_date.days_ago', ['count' => $pastDays]);
        }
        if ($pastDays < 30) {
            $weeks = (int) round($pastDays / 7);
            return $weeks === 1
                ? __('admin.relative_date.week_ago')
                : __('admin.relative_date.weeks_ago', ['count' => $weeks]);
        }
        $months = (int) round($pastDays / 30.416);
        if ($months < 12) {
            return $months === 1
                ? __('admin.relative_date.month_ago')
                : __('admin.relative_date.months_ago', ['count' => $months]);
        }
        $years = (int) round($pastDays / 365);
        return $years === 1
            ? __('admin.relative_date.year_ago')
            : __('admin.relative_date.years_ago', ['count' => $years]);
    }

    private function formatClients(Collection $allBookings): Collection
    {
        return $allBookings
            ->groupBy(function (Booking $b): string {
                $normName = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $b->customer_name)));
                $digits = preg_replace('/[^\d]/', '', (string) $b->customer_phone);
                if (str_starts_with($digits, '62') && strlen($digits) >= 10) {
                    $digits = '0' . substr($digits, 2);
                }

                return $normName . '|' . $digits;
            })
            ->map(function ($group, string $clientKey) {
                /** @var Booking $latest */
                $latest = $group->sortByDesc('event_date')->first();
                $totalSpent = (float) $group->whereIn('status', ['confirmed', 'completed'])->sum('grand_total');
                $hasActive = $group->whereIn('status', ['confirmed', 'pending_verification'])->isNotEmpty();
                $hasCompleted = $group->where('status', 'completed')->isNotEmpty();
                $jobSource = trim((string) ($latest->job_source ?? ''));

                return [
                    'id'                  => $latest->id,
                    'client_key'          => $clientKey,
                    'name'                => $latest->customer_name,
                    'job_source'          => $jobSource,
                    'email'               => $latest->customer_email ?: '-',
                    'phone'               => Booking::formatDisplayPhone($latest->customer_phone),
                    'avatar'              => 'https://ui-avatars.com/api/?name=' . urlencode($latest->customer_name) . '&background=E6F4F1&color=045D56&bold=true&size=128',
                    'package'             => $latest->package_name,
                    'totalBookings'       => $group->count(),
                    'totalSpent'          => $totalSpent,
                    'totalSpentFormatted' => 'Rp ' . number_format($totalSpent, 0, ',', '.'),
                    'lastEvent'           => Carbon::parse($latest->event_date)->format('M d, Y'),
                    'status'              => $hasActive ? 'Active' : ($hasCompleted ? 'Complete' : 'Lead'),
                    'whatsapp_url'        => $latest->whatsapp_url,
                    'bookingIds'          => $group->pluck('id')->values()->all(),
                ];
            })
            ->values();
    }

    private function formatPackages(Collection $packages): Collection
    {
        return $packages->map(fn (Package $p) => [
            'id'              => $p->id,
            'name'            => $p->name,
            'price'           => (float) $p->base_price,
            'price_formatted' => 'Rp ' . number_format((float) $p->base_price, 0, ',', '.'),
            'description'     => $p->description ?: 'Complete tent & event equipment rental package by NK Barokah Tenda.',
            'raw_description' => (string) ($p->description ?? ''),
            'is_active'       => (bool) $p->is_active,
            'is_public'       => (bool) ($p->is_public ?? true),
            'booked_count'    => (int) $p->bookings_count,
            'can_delete'      => (int) $p->bookings_count === 0,
            'toggle_url'      => route('admin.packages.toggle', $p->id),
            'delete_url'      => route('admin.packages.destroy', $p->id),
        ])->values();
    }

    private function formatAddons(Collection $addons): Collection
    {
        return $addons->map(function (Addon $a) {
            $category = ($a->category && isset(Addon::CATEGORIES[$a->category]))
                ? $a->category
                : Addon::inferCategoryFromName($a->name);
            $usedCount = (int) ($a->booking_addons_count ?? 0);

            return [
                'id'              => $a->id,
                'name'            => $a->name,
                'category'        => $category,
                'category_label'  => Addon::CATEGORIES[$category] ?? 'Tenda & Lampu',
                'unit'            => $a->unit ?: 'unit',
                'price'           => (float) $a->unit_price,
                'price_formatted' => 'Rp ' . number_format((float) $a->unit_price, 0, ',', '.'),
                'is_active'       => (bool) $a->is_active,
                'used_count'      => $usedCount,
                'can_delete'      => $usedCount === 0,
                'toggle_url'      => route('admin.addons.toggle', $a->id),
                'delete_url'      => route('admin.addons.destroy', $a->id),
            ];
        })->values();
    }

    private function formatAllCrewWages(Collection $allBookings, string $locale): Collection
    {
        $fmtNum = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
        $items = collect();

        foreach ($allBookings as $b) {
            if (!$b->relationLoaded('crewWages')) {
                continue;
            }
            $eventDate = Carbon::parse($b->event_date)->locale($locale);
            $eventEndDate = $b->event_end_date ? Carbon::parse($b->event_end_date)->locale($locale) : $eventDate->copy();
            $dateShort = $eventDate->isSameDay($eventEndDate)
                ? $eventDate->isoFormat('D MMM Y')
                : ($eventDate->month === $eventEndDate->month
                    ? $eventDate->isoFormat('D') . ' - ' . $eventEndDate->isoFormat('D MMM Y')
                    : $eventDate->isoFormat('D MMM') . ' - ' . $eventEndDate->isoFormat('D MMM Y'));

            foreach ($b->crewWages as $w) {
                $dimLabel = ($w->length_m && $w->width_m)
                    ? $fmtNum($w->length_m) . ' × ' . $fmtNum($w->width_m) . 'm'
                    : null;

                $items->push([
                    'id'                 => $w->id,
                    'booking_id'         => $b->id,
                    'invoice_code'       => $b->invoice_number,
                    'client_name'        => $b->customer_name,
                    'package_name'       => $b->package_name,
                    'event_date_short'   => $dateShort,
                    'event_month_key'    => $eventDate->format('Y-m'),
                    'wage_type_name'     => $w->wage_type_name,
                    'unit'               => $w->unit ?: 'm²',
                    'length_m'           => $w->length_m !== null ? (float) $w->length_m : null,
                    'width_m'            => $w->width_m !== null ? (float) $w->width_m : null,
                    'dimension_label'    => $dimLabel,
                    'meters'             => (float) $w->meters,
                    'meters_formatted'   => $fmtNum($w->meters) . ' ' . ($w->unit ?: 'm²'),
                    'rate_per_meter'     => (float) $w->rate_per_meter,
                    'rate_formatted'     => 'Rp ' . number_format((float) $w->rate_per_meter, 0, ',', '.'),
                    'subtotal'           => (float) $w->subtotal,
                    'subtotal_formatted' => 'Rp ' . number_format((float) $w->subtotal, 0, ',', '.'),
                    'notes'              => $w->notes ?: '',
                    'is_paid'            => (bool) $w->is_paid,
                    'paid_at_label'      => $w->paid_at
                        ? ($locale === 'id'
                            ? $w->paid_at->copy()->locale('id')->isoFormat('D MMM Y')
                            : $w->paid_at->format('M d, Y'))
                        : null,
                    'created_at_ts'      => $w->created_at ? $w->created_at->timestamp : 0,
                    'toggle_paid_url'    => route('admin.bookings.crew_wages.toggle_paid', ['id' => $b->id, 'wage_id' => $w->id]),
                    'delete_url'         => route('admin.bookings.crew_wages.delete', ['id' => $b->id, 'wage_id' => $w->id]),
                ]);
            }
        }

        return $items->sortByDesc('id')->values();
    }

    private function calculateMetrics(Collection $allBookings, Carbon $today, bool $includeCrewWages = false): array
    {
        $todayCount = $allBookings->filter(function ($b) use ($today) {
            if ($b->status === 'rejected') {
                return false;
            }
            $start = Carbon::parse($b->event_date)->startOfDay();
            $end = ($b->event_end_date ? Carbon::parse($b->event_end_date) : $start)->endOfDay();
            return $today->between($start, $end);
        })->count();

        $upcomingCount = $allBookings->filter(function ($b) use ($today) {
            if (!in_array($b->status, ['pending_verification', 'confirmed'])) {
                return false;
            }
            return Carbon::parse($b->event_date)->startOfDay()->greaterThan($today);
        })->count();

        $pendingCount = $allBookings->where('status', 'pending_verification')->count();
        $outstandingBookings = $allBookings->filter(fn ($b) => in_array($b->status, ['pending_verification', 'confirmed', 'completed'], true) && (float) $b->remaining_balance > 0);
        $totalCollected = (float) $allBookings->filter(function (Booking $b) {
            return in_array($b->status, ['confirmed', 'completed'], true)
                || ($b->status === 'rejected' && (bool) $b->dp_forfeited);
        })->sum('amount_paid');
        $totalOutstanding = (float) $outstandingBookings->sum('remaining_balance');
        $totalBilled = (float) $allBookings->where('status', '!=', 'rejected')->sum('grand_total');

        $totalCrewWages = 0.0;
        $totalCrewWagesPaid = 0.0;
        $unpaidWagesCount = 0;
        if ($includeCrewWages) {
            foreach ($allBookings as $b) {
                if ($b->status === 'rejected' || !$b->relationLoaded('crewWages')) {
                    continue;
                }
                foreach ($b->crewWages as $w) {
                    $sub = (float) $w->subtotal;
                    $totalCrewWages += $sub;
                    if ($w->is_paid) {
                        $totalCrewWagesPaid += $sub;
                    } else {
                        $unpaidWagesCount++;
                    }
                }
            }
        }
        $totalCrewWagesUnpaid = max(0.0, $totalCrewWages - $totalCrewWagesPaid);
        $netRevenue = $totalCollected - $totalCrewWagesPaid;
        $netAfterAllWages = $totalCollected - $totalCrewWages;

        $topPackage = $allBookings
            ->where('status', '!=', 'rejected')
            ->filter(fn ($b) => $b->event_type !== 'sewa_alat' && (float) $b->package_price > 0)
            ->groupBy('package_name')
            ->sortByDesc(fn ($g) => $g->count())
            ->keys()
            ->first() ?? 'Paket 1';

        $twoDaysAhead = $today->copy()->addDays(2);
        $loadingSoonCount = $allBookings->filter(function (Booking $b) use ($today, $twoDaysAhead) {
            if (!in_array($b->status, ['confirmed', 'pending_verification'])) {
                return false;
            }
            $setupDate = $b->effective_setup_date->copy()->startOfDay();
            return $setupDate->between($today, $twoDaysAhead);
        })->count();

        $pendingSurveysCount = $allBookings->filter(function (Booking $b) {
            return $b->status !== 'rejected'
                && (bool) $b->survey_requested
                && in_array($b->survey_status ?? 'requested', ['requested', 'scheduled'], true);
        })->count();

        $todayIso = $today->format('Y-m-d');
        $todayFieldTasks = 0;
        $upcomingFieldTasks = 0;
        foreach ($allBookings as $b) {
            if ($b->status === 'rejected') {
                continue;
            }
            $setupIso = $b->effective_setup_date->format('Y-m-d');
            $endDate = $b->event_end_date ? Carbon::parse($b->event_end_date) : Carbon::parse($b->event_date);
            $teardownIso = $endDate->copy()->addDay()->format('Y-m-d');

            if ($setupIso === $todayIso) {
                $todayFieldTasks++;
            }
            if ($teardownIso === $todayIso) {
                $todayFieldTasks++;
            }

            if ($b->status !== 'completed') {
                if ($setupIso > $todayIso) {
                    $upcomingFieldTasks++;
                }
                if ($teardownIso > $todayIso) {
                    $upcomingFieldTasks++;
                }
            }
        }

        return [
            'today_schedule'        => $todayCount,
            'today_field_tasks'     => $todayFieldTasks,
            'upcoming_count'        => $upcomingCount,
            'upcoming_field_tasks'  => $upcomingFieldTasks,
            'pending_count'         => $pendingCount,
            'outstanding_count'     => $outstandingBookings->count(),
            'loading_soon_count'    => $loadingSoonCount,
            'pending_surveys_count' => $pendingSurveysCount,
            'total_bookings'        => $allBookings->count(),
            'revenue'               => $totalCollected,
            'revenue_short'         => $totalCollected >= 1000000
                ? 'Rp ' . number_format($totalCollected / 1000000, $totalCollected % 1000000 === 0 ? 0 : 1, ',', '.') . ' Jt'
                : 'Rp ' . number_format($totalCollected, 0, ',', '.'),
            'total_collected_fmt'       => 'Rp ' . number_format($totalCollected, 0, ',', '.'),
            'total_outstanding_fmt'     => 'Rp ' . number_format($totalOutstanding, 0, ',', '.'),
            'total_billed_fmt'          => 'Rp ' . number_format($totalBilled, 0, ',', '.'),
            'total_crew_wages'          => $totalCrewWages,
            'total_crew_wages_fmt'      => 'Rp ' . number_format($totalCrewWages, 0, ',', '.'),
            'total_crew_wages_paid'     => $totalCrewWagesPaid,
            'total_crew_wages_paid_fmt' => 'Rp ' . number_format($totalCrewWagesPaid, 0, ',', '.'),
            'total_crew_wages_unpaid'   => $totalCrewWagesUnpaid,
            'total_crew_wages_unpaid_fmt' => 'Rp ' . number_format($totalCrewWagesUnpaid, 0, ',', '.'),
            'unpaid_wages_count'        => $unpaidWagesCount,
            'net_revenue'               => $netRevenue,
            'net_revenue_fmt'           => 'Rp ' . number_format($netRevenue, 0, ',', '.'),
            'net_after_all_wages'       => $netAfterAllWages,
            'net_after_all_wages_fmt'   => 'Rp ' . number_format($netAfterAllWages, 0, ',', '.'),
            'top_package'               => $topPackage,
        ];
    }
}
