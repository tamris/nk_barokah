<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncBookingToGoogleServicesJob;
use App\Mail\BookingConfirmedMail;
use App\Mail\BookingSettledMail;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Setting;
use App\Services\AdminDashboardService;
use App\Services\AdminNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class BookingManagementController extends Controller
{
    public function __construct(
        private readonly AdminDashboardService $dashboardService
    ) {}

    public function index()
    {
        $isOwner = Auth::user()?->isOwner() ?? false;

        return view('admin.bookings.index', $this->dashboardService->getDashboardData($isOwner));
    }

    /**
     * Lightweight polling endpoint for Smart Auto-Sync.
     * Returns minimal JSON when unchanged; returns fresh payloads when new bookings or updates occur.
     */
    public function liveSync(Request $request, AdminNotificationService $notificationService): JsonResponse
    {
        $isOwner = Auth::user()?->isOwner() ?? false;
        $clientSig = trim((string) $request->query('sig', ''));
        $currentSig = $this->dashboardService->computeSyncSignature($isOwner);

        if ($clientSig !== '' && hash_equals($currentSig, $clientSig)) {
            return response()->json([
                'changed'   => false,
                'signature' => $currentSig,
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $data = $this->dashboardService->getDashboardData($isOwner);
        $notifs = $notificationService->getNotifications();

        return response()->json([
            'changed'              => true,
            'signature'            => $currentSig,
            'allBookings'          => $data['bookingsPayload']->values()->all(),
            'clientsList'          => $data['clientsPayload']->values()->all(),
            'crewWagesList'        => $isOwner ? $data['crewWagesPayload']->values()->all() : [],
            'cashFlowTransactions' => $isOwner ? ($data['cashFlowPayload']['transactions'] ?? []) : [],
            'metrics'              => $data['metrics'],
            'notifications'        => [
                'urgent_count'     => (int) ($notifs['urgent_count'] ?? 0),
                'field_count'      => (int) ($notifs['field_count'] ?? 0),
                'total_count'      => (int) ($notifs['total_count'] ?? 0),
                'action_required'  => $isOwner ? $notifs['action_required']->values()->all() : [],
                'field_operations' => $notifs['field_operations']->values()->all(),
            ],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function show($id): RedirectResponse
    {
        $booking = Booking::findOrFail($id);

        if (!Auth::user()?->isOwner() && !in_array($booking->status, ['confirmed', 'completed'], true)) {
            abort(403, 'Field staff can only access confirmed or completed bookings.');
        }

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id]);
    }

    private function resolveCustomVendorPackage(): Package
    {
        return Package::firstOrCreate(
            ['slug' => 'custom-paket-vendor'],
            [
                'name'        => 'Paket Khusus / Custom',
                'base_price'  => 0,
                'description' => 'Paket custom khusus vendor atau kesepakatan langsung admin.',
                'is_active'   => false,
                'is_public'   => false,
            ]
        );
    }

    public function store(Request $request): RedirectResponse
    {
        foreach (['custom_package_price', 'transport_fee', 'owner_discount', 'nominal_dp'] as $moneyField) {
            if ($request->filled($moneyField) && is_string($request->input($moneyField))) {
                $raw = (string) $request->input($moneyField);
                $clean = preg_match('/^\d+\.\d{2}$/', $raw)
                    ? (float) $raw
                    : (float) preg_replace('/[^\d]/', '', $raw);
                $request->merge([$moneyField => $clean]);
            }
        }

        $validated = $request->validate([
            'submission_token'       => ['nullable', 'string', 'max:100'],
            'event_type'             => ['required', 'string', 'in:pernikahan,lamaran,khitanan,tasyakuran,instansi,sewa_alat'],
            'customer_name'          => ['required', 'string', 'max:150'],
            'customer_phone'         => ['required', 'string', 'max:25'],
            'customer_email'         => ['nullable', 'email', 'max:100'],
            'child_name'             => ['nullable', 'string', 'max:150'],
            'event_date'             => ['required', 'date'],
            'event_end_date'         => ['nullable', 'date', 'after_or_equal:event_date'],
            'package_mode'           => ['nullable', 'string', 'in:catalog,custom'],
            'package_id'             => ['nullable', 'integer', 'exists:packages,id'],
            'custom_package_name'    => ['nullable', 'string', 'max:150'],
            'custom_package_price'   => ['nullable', 'numeric', 'min:0'],
            'custom_package_details' => ['nullable', 'string', 'max:2000'],
            'addons'                 => ['nullable', 'array'],
            'addons.*.id'            => ['required_with:addons', 'integer', 'exists:addons,id'],
            'addons.*.qty'           => ['required_with:addons', 'integer', 'min:1'],
            'venue_address'          => ['nullable', 'string', 'max:500'],
            'address_landmark'       => ['nullable', 'string', 'max:255'],
            'tent_color_theme'       => ['nullable', 'string', 'max:100'],
            'custom_tent_size'       => ['nullable', 'string', 'max:150'],
            'job_source'             => ['nullable', 'string', 'max:100'],
            'operational_notes'      => ['nullable', 'string', 'max:1000'],
            'transport_fee'          => ['nullable', 'numeric', 'min:0'],
            'discount_percent'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            'owner_discount'         => ['nullable', 'numeric', 'min:0'],
            'payment_type'           => ['required', 'string', 'in:dp,lunas,tempo'],
            'nominal_dp'             => ['nullable', 'numeric', 'min:0'],
            'status'                 => ['required', 'string', 'in:confirmed,pending_verification'],
            'survey_requested'       => ['nullable', 'boolean'],
            'survey_date'            => ['nullable', 'date'],
            'survey_time_slot'       => ['nullable', 'string', 'in:morning,afternoon,flexible'],
            'payment_proof'          => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $isSewaAlat = $validated['event_type'] === 'sewa_alat';
        $isCustomPackage = !$isSewaAlat && (($validated['package_mode'] ?? 'catalog') === 'custom');

        if ($isSewaAlat) {
            $package = Package::where('slug', 'custom-alat-saja')
                ->orWhere('base_price', 0)
                ->first();
            if (!$package) {
                $package = Package::create([
                    'name'        => 'Custom',
                    'slug'        => 'custom-alat-saja',
                    'base_price'  => 0,
                    'description' => 'Sewa alat pesta lepas tanpa konstruksi tenda.',
                    'is_active'   => true,
                    'is_public'   => true,
                ]);
            }
            $effectivePackageName = $package->name;
            $effectivePackagePrice = (float) $package->base_price;
            $customPackageDetails = null;
        } elseif ($isCustomPackage) {
            $customName = trim((string) ($validated['custom_package_name'] ?? ''));
            if ($customName === '') {
                throw ValidationException::withMessages([
                    'custom_package_name' => __('admin.manual_booking.custom_package_name_required'),
                ]);
            }
            if (!isset($validated['custom_package_price']) || $validated['custom_package_price'] === '' || (float) $validated['custom_package_price'] < 0) {
                throw ValidationException::withMessages([
                    'custom_package_price' => __('admin.manual_booking.custom_package_price_required'),
                ]);
            }
            $package = $this->resolveCustomVendorPackage();
            $effectivePackageName = $customName;
            $effectivePackagePrice = round((float) $validated['custom_package_price']);
            $customPackageDetails = trim((string) ($validated['custom_package_details'] ?? '')) ?: null;
        } else {
            if (empty($validated['package_id'])) {
                throw ValidationException::withMessages([
                    'package_id' => __('admin.manual_booking.package_required'),
                ]);
            }
            $package = Package::findOrFail($validated['package_id']);
            $effectivePackageName = $package->name;
            $effectivePackagePrice = (float) $package->base_price;
            $customPackageDetails = null;
        }

        // Hitung Add-ons secara server-side
        $addonsPayload = [];
        $addonTotalPrice = 0.0;
        if (!empty($validated['addons'])) {
            foreach ($validated['addons'] as $item) {
                $qty = (int) ($item['qty'] ?? 0);
                if ($qty > 0) {
                    $addon = Addon::findOrFail($item['id']);
                    $subtotal = (float) $addon->unit_price * $qty;
                    $addonTotalPrice += $subtotal;
                    $addonsPayload[] = [
                        'addon_id'      => $addon->id,
                        'addon_name'    => $addon->name,
                        'unit_price'    => $addon->unit_price,
                        'quantity'      => $qty,
                        'subtotal'      => $subtotal,
                        'added_by_role' => 'owner',
                    ];
                }
            }
        }

        if ($isSewaAlat && empty($addonsPayload)) {
            throw ValidationException::withMessages([
                'addons' => __('admin.manual_booking.addons_required_sewa_alat'),
            ]);
        }

        $submissionToken = trim((string) ($validated['submission_token'] ?? ''));
        $tokenCacheKey = $submissionToken !== '' ? "admin_manual_booking_token:{$submissionToken}" : null;

        if ($tokenCacheKey !== null) {
            $existingId = Cache::get($tokenCacheKey);
            if ($existingId) {
                $existingBooking = Booking::find($existingId);
                if ($existingBooking) {
                    return redirect()->route('admin.bookings.index', ['booking_id' => $existingBooking->id])
                        ->with('success', __('admin.manual_booking.created_success', [
                            'invoice' => $existingBooking->invoice_number,
                            'name'    => $existingBooking->customer_name,
                        ]));
                }
            }
        }

        $lock = $submissionToken !== ''
            ? Cache::lock("admin_manual_booking_lock:{$submissionToken}", 15)
            : null;

        $createdNew = false;

        try {
            if ($lock) {
                $lock->block(10);
                $existingId = Cache::get($tokenCacheKey);
                if ($existingId) {
                    $existingBooking = Booking::find($existingId);
                    if ($existingBooking) {
                        return redirect()->route('admin.bookings.index', ['booking_id' => $existingBooking->id])
                            ->with('success', __('admin.manual_booking.created_success', [
                                'invoice' => $existingBooking->invoice_number,
                                'name'    => $existingBooking->customer_name,
                            ]));
                    }
                }
            }

            $booking = DB::transaction(function () use (
                $request,
                $validated,
                $package,
                $isSewaAlat,
                $isCustomPackage,
                $effectivePackageName,
                $effectivePackagePrice,
                $customPackageDetails,
                $addonsPayload,
                $addonTotalPrice
            ) {
                $eventDate = $validated['event_date'];
                $eventEndDate = !empty($validated['event_end_date']) ? $validated['event_end_date'] : $eventDate;
                $start = Carbon::parse($eventDate)->startOfDay();
                $end = Carbon::parse($eventEndDate)->startOfDay();
                $durationDays = max(1, (int) ($start->diffInDays($end) + 1));

                $standardDays = (int) Setting::get('standard_package_max_days', 2);
                $extraDays = max(0, $durationDays - $standardDays);
                $extraDayChargeRate = Setting::getExtraDayChargeRateFloat();
                $additionalDayCharge = round($extraDays * $extraDayChargeRate * $effectivePackagePrice);

                $transportFee = max(0.0, (float) ($validated['transport_fee'] ?? 0));
                $grossTotal = $effectivePackagePrice + $addonTotalPrice + $additionalDayCharge + $transportFee;
                $discountPercent = max(0.0, min(100.0, (float) ($validated['discount_percent'] ?? 0)));
                $discountAmount = $discountPercent > 0 ? round(($discountPercent / 100) * $grossTotal) : 0.0;
                $afterVendorDiscount = max(0.0, $grossTotal - $discountAmount);
                $ownerDiscount = min($afterVendorDiscount, max(0.0, (float) ($validated['owner_discount'] ?? 0)));
                $grandTotal = max(0.0, $afterVendorDiscount - $ownerDiscount);

                if ($validated['payment_type'] === 'lunas') {
                    $amountPaid = $grandTotal;
                    $remaining = 0.0;
                    $storedPaymentType = 'lunas';
                } elseif ($validated['payment_type'] === 'tempo') {
                    $amountPaid = 0.0;
                    $remaining = $grandTotal;
                    $storedPaymentType = 'dp';
                } else {
                    $amountPaid = min($grandTotal, max(0.0, (float) ($validated['nominal_dp'] ?? 0)));
                    $remaining = max(0.0, $grandTotal - $amountPaid);
                    $storedPaymentType = ($grandTotal > 0 && $remaining <= 0) ? 'lunas' : 'dp';
                }

                $proofPath = $request->hasFile('payment_proof')
                    ? $request->file('payment_proof')->store('proofs/' . date('Y/m'), 'public')
                    : '';

                $currentMonth = date('m');
                $countThisMonth = Booking::whereYear('created_at', date('Y'))
                    ->whereMonth('created_at', date('m'))
                    ->count() + 1;

                do {
                    $invoiceNumber = 'NKB/' . $currentMonth . '/' . str_pad((string) $countThisMonth, 2, '0', STR_PAD_LEFT);
                    $countThisMonth++;
                } while (Booking::where('invoice_number', $invoiceNumber)->exists());

                $surveyRequested = !$isSewaAlat && $request->boolean('survey_requested');

                $cleanPhone = preg_replace('/[^\d]/', '', (string) $validated['customer_phone']) ?: trim($validated['customer_phone']);

                $booking = Booking::create([
                    'invoice_number'         => $invoiceNumber,
                    'customer_name'          => strtoupper(trim($validated['customer_name'])),
                    'customer_phone'         => $cleanPhone,
                    'customer_email'         => $validated['customer_email'] ?? null,
                    'event_type'             => $validated['event_type'],
                    'child_name'             => $validated['event_type'] === 'khitanan' ? ($validated['child_name'] ?? null) : null,
                    'event_date'             => $eventDate,
                    'event_end_date'         => $eventEndDate,
                    'duration_days'          => $durationDays,
                    'package_id'             => $package->id,
                    'package_name'           => $effectivePackageName,
                    'package_price'          => $effectivePackagePrice,
                    'is_custom_package'      => $isCustomPackage,
                    'custom_package_details' => $customPackageDetails,
                    'additional_day_charge'  => $additionalDayCharge,
                    'addon_total_price'      => $addonTotalPrice,
                    'transport_fee'          => $transportFee,
                    'discount_percent'       => $discountPercent,
                    'discount_amount'        => $discountAmount,
                    'owner_discount'         => $ownerDiscount,
                    'grand_total'            => $grandTotal,
                    'amount_paid'            => $amountPaid,
                    'remaining_balance'      => $remaining,
                    'payment_type'           => $storedPaymentType,
                    'payment_proof_path'     => $proofPath,
                    'status'                 => $validated['status'],
                    'venue_address'          => $validated['venue_address'] ?? null,
                    'address_landmark'       => $validated['address_landmark'] ?? null,
                    'tent_color_theme'       => $isSewaAlat ? null : ($validated['tent_color_theme'] ?? null),
                    'custom_tent_size'       => $isSewaAlat ? null : ($validated['custom_tent_size'] ?? null),
                    'job_source'             => $validated['job_source'] ?? 'Manual Admin',
                    'operational_notes'      => $validated['operational_notes'] ?? null,
                    'survey_requested'       => $surveyRequested,
                    'survey_date'            => $surveyRequested ? ($validated['survey_date'] ?? null) : null,
                    'survey_time_slot'       => $surveyRequested ? ($validated['survey_time_slot'] ?? 'flexible') : null,
                    'survey_status'          => $surveyRequested ? 'scheduled' : 'none',
                ]);

                if (!empty($addonsPayload)) {
                    $booking->addons()->createMany($addonsPayload);
                }

                return $booking;
            });

            $createdNew = true;
            if ($tokenCacheKey !== null) {
                Cache::put($tokenCacheKey, $booking->id, now()->addMinutes(30));
            }
        } finally {
            optional($lock)->release();
        }

        if ($createdNew) {
            SyncBookingToGoogleServicesJob::dispatch($booking);
        }

        $emailNote = ($createdNew && $booking->status === 'confirmed')
            ? $this->sendConfirmationEmailIfApplicable($booking->fresh(['package', 'addons']))
            : '';

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', __('admin.manual_booking.created_success', [
                'invoice' => $booking->invoice_number,
                'name'    => $booking->customer_name,
            ]) . $emailNote);
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $booking = Booking::with('addons')->findOrFail($id);

        if (in_array($booking->status, ['completed', 'rejected'], true)) {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', __('admin.edit_booking.locked_status'));
        }

        if ($request->filled('custom_package_price') && is_string($request->input('custom_package_price'))) {
            $raw = (string) $request->input('custom_package_price');
            $clean = preg_match('/^\d+\.\d{2}$/', $raw)
                ? (float) $raw
                : (float) preg_replace('/[^\d]/', '', $raw);
            $request->merge(['custom_package_price' => $clean]);
        }

        $validated = $request->validate([
            'submission_token'       => ['nullable', 'string', 'max:100'],
            'event_type'             => ['required', 'string', 'in:pernikahan,lamaran,khitanan,tasyakuran,instansi,sewa_alat'],
            'customer_name'          => ['required', 'string', 'max:150'],
            'customer_phone'         => ['required', 'string', 'max:25'],
            'customer_email'         => ['nullable', 'email', 'max:100'],
            'child_name'             => ['nullable', 'string', 'max:150'],
            'event_date'             => ['required', 'date'],
            'event_end_date'         => ['nullable', 'date', 'after_or_equal:event_date'],
            'package_mode'           => ['nullable', 'string', 'in:catalog,custom'],
            'package_id'             => ['nullable', 'integer', 'exists:packages,id'],
            'custom_package_name'    => ['nullable', 'string', 'max:150'],
            'custom_package_price'   => ['nullable', 'numeric', 'min:0'],
            'custom_package_details' => ['nullable', 'string', 'max:2000'],
            'venue_address'          => ['nullable', 'string', 'max:500'],
            'address_landmark'       => ['nullable', 'string', 'max:255'],
        ]);

        $isSewaAlat = $validated['event_type'] === 'sewa_alat';
        $isCustomPackage = !$isSewaAlat && (($validated['package_mode'] ?? ($booking->is_custom_package ? 'custom' : 'catalog')) === 'custom');

        if ($isSewaAlat) {
            $package = Package::where('slug', 'custom-alat-saja')
                ->orWhere('base_price', 0)
                ->first();
            if (!$package) {
                $package = Package::create([
                    'name'        => 'Custom',
                    'slug'        => 'custom-alat-saja',
                    'base_price'  => 0,
                    'description' => 'Sewa alat pesta lepas tanpa konstruksi tenda.',
                    'is_active'   => true,
                    'is_public'   => true,
                ]);
            }
            $effectivePackageName = $package->name;
            $effectivePackagePrice = (float) $package->base_price;
            $customPackageDetails = null;
        } elseif ($isCustomPackage) {
            $customName = trim((string) ($validated['custom_package_name'] ?? ''));
            if ($customName === '') {
                throw ValidationException::withMessages([
                    'custom_package_name' => __('admin.manual_booking.custom_package_name_required'),
                ]);
            }
            if (!isset($validated['custom_package_price']) || $validated['custom_package_price'] === '' || (float) $validated['custom_package_price'] < 0) {
                throw ValidationException::withMessages([
                    'custom_package_price' => __('admin.manual_booking.custom_package_price_required'),
                ]);
            }
            $package = $this->resolveCustomVendorPackage();
            $effectivePackageName = $customName;
            $effectivePackagePrice = round((float) $validated['custom_package_price']);
            $customPackageDetails = trim((string) ($validated['custom_package_details'] ?? '')) ?: null;
        } else {
            if (empty($validated['package_id'])) {
                throw ValidationException::withMessages([
                    'package_id' => __('admin.manual_booking.package_required'),
                ]);
            }
            $package = Package::findOrFail($validated['package_id']);
            $effectivePackageName = $package->name;
            $effectivePackagePrice = (float) $package->base_price;
            $customPackageDetails = null;
        }

        DB::transaction(function () use (
            $booking,
            $validated,
            $package,
            $isSewaAlat,
            $isCustomPackage,
            $effectivePackageName,
            $effectivePackagePrice,
            $customPackageDetails
        ) {
            $oldStart = Carbon::parse($booking->event_date)->startOfDay();
            $newEventDate = $validated['event_date'];
            $newEventEndDate = !empty($validated['event_end_date']) ? $validated['event_end_date'] : $newEventDate;
            $newStart = Carbon::parse($newEventDate)->startOfDay();
            $newEnd = Carbon::parse($newEventEndDate)->startOfDay();
            $durationDays = max(1, (int) ($newStart->diffInDays($newEnd) + 1));

            // Keep custom setup_date aligned by shifting with the same day delta when rescheduled
            $setupDate = $booking->setup_date;
            if ($setupDate && !$oldStart->isSameDay($newStart)) {
                $dayShift = (int) $oldStart->diffInDays($newStart, false);
                $setupDate = Carbon::parse($setupDate)->addDays($dayShift)->format('Y-m-d');
            }

            $standardDays = (int) Setting::get('standard_package_max_days', 2);
            $extraDays = max(0, $durationDays - $standardDays);
            $extraDayChargeRate = Setting::getExtraDayChargeRateFloat();
            $additionalDayCharge = round($extraDays * $extraDayChargeRate * $effectivePackagePrice);

            $cleanPhone = preg_replace('/[^\d]/', '', (string) $validated['customer_phone']) ?: trim($validated['customer_phone']);

            $booking->update([
                'event_type'             => $validated['event_type'],
                'customer_name'          => strtoupper(trim($validated['customer_name'])),
                'customer_phone'         => $cleanPhone,
                'customer_email'         => $validated['customer_email'] ?? null,
                'child_name'             => $validated['event_type'] === 'khitanan' ? ($validated['child_name'] ?? null) : null,
                'event_date'             => $newEventDate,
                'event_end_date'         => $newEventEndDate,
                'duration_days'          => $durationDays,
                'setup_date'             => $setupDate,
                'package_id'             => $package->id,
                'package_name'           => $effectivePackageName,
                'package_price'          => $effectivePackagePrice,
                'is_custom_package'      => $isCustomPackage,
                'custom_package_details' => $customPackageDetails,
                'additional_day_charge'  => $additionalDayCharge,
                'venue_address'          => $validated['venue_address'] ?? null,
                'address_landmark'       => $validated['address_landmark'] ?? null,
                'tent_color_theme'       => $isSewaAlat ? null : $booking->tent_color_theme,
                'custom_tent_size'       => $isSewaAlat ? null : $booking->custom_tent_size,
            ]);

            $booking->recalculateTotals();
            $booking->refresh();

            $newPaymentType = ((float) $booking->remaining_balance > 0) ? 'dp' : 'lunas';
            if ($booking->payment_type !== $newPaymentType) {
                $booking->update(['payment_type' => $newPaymentType]);
            }
        });

        SyncBookingToGoogleServicesJob::dispatch($booking->fresh('addons'));

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', __('admin.edit_booking.updated_success', [
                'invoice' => $booking->invoice_number,
                'name'    => $booking->fresh()->customer_name,
            ]));
    }

    public function confirm($id): RedirectResponse
    {
        $booking = Booking::with(['package', 'addons'])->findOrFail($id);
        $booking->update(['status' => 'confirmed']);

        SyncBookingToGoogleServicesJob::dispatch($booking);

        $emailNote = $this->sendConfirmationEmailIfApplicable($booking->fresh(['package', 'addons']));

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Reservasi #{$booking->invoice_number} atas nama {$booking->customer_name} berhasil diverifikasi & dikonfirmasi sah!{$emailNote}");
    }

    public function reject($id): RedirectResponse
    {
        $booking = Booking::with('addons')->findOrFail($id);

        if ($booking->status === 'completed') {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', __('admin.detail.cancel_completed_blocked'));
        }

        if ($booking->status === 'confirmed' && (float) $booking->remaining_balance <= 0) {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', __('admin.detail.cancel_paid_blocked'));
        }

        $wasConfirmed = $booking->status === 'confirmed';
        $hasPaidDeposit = (float) $booking->amount_paid > 0;
        $dpForfeited = $wasConfirmed && $hasPaidDeposit;

        $booking->update([
            'status'            => 'rejected',
            'dp_forfeited'      => $dpForfeited,
            'remaining_balance' => $wasConfirmed ? 0 : $booking->remaining_balance,
        ]);

        SyncBookingToGoogleServicesJob::dispatch($booking);

        if ($dpForfeited) {
            $paidFormatted = 'Rp ' . number_format((float) $booking->amount_paid, 0, ',', '.');

            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('success', "Pesanan #{$booking->invoice_number} ({$booking->customer_name}) dibatalkan. DP sebesar {$paidFormatted} dicatat HANGUS dan slot tanggal acara kembali tersedia.");
        }

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Reservasi #{$booking->invoice_number} atas nama {$booking->customer_name} telah ditolak.");
    }

    public function complete($id): RedirectResponse
    {
        $booking = Booking::with(['package', 'addons'])->findOrFail($id);

        if ($booking->status !== 'confirmed') {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', __('admin.detail.complete_not_confirmed'));
        }

        $eventEndDate = Carbon::parse($booking->event_end_date ?: $booking->event_date)->startOfDay();
        if (Carbon::today()->lt($eventEndDate)) {
            $formattedDate = $eventEndDate->copy()->locale(app()->getLocale())->isoFormat('D MMM Y');

            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', __('admin.detail.complete_too_early', ['date' => $formattedDate]));
        }

        $booking->update([
            'status' => 'completed',
        ]);

        SyncBookingToGoogleServicesJob::dispatch($booking->fresh(['package', 'addons']));

        $remaining = max(0.0, (float) $booking->remaining_balance);
        if ($remaining > 0) {
            $remainingFmt = 'Rp ' . number_format($remaining, 0, ',', '.');

            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('success', "Status acara #{$booking->invoice_number} ({$booking->customer_name}) telah ditandai selesai. Sisa tagihan sebesar {$remainingFmt} tetap tercatat di piutang hingga pelunasan diterima.");
        }

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Status acara #{$booking->invoice_number} ({$booking->customer_name}) telah ditandai selesai (Pembayaran LUNAS 100%).");
    }

    public function settle(Request $request, $id): RedirectResponse
    {
        $booking = Booking::with(['package', 'addons'])->findOrFail($id);

        if ($booking->status === 'rejected') {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', __('admin.detail.settle_cancelled_blocked'));
        }

        $currentRemaining = max(0.0, (float) $booking->remaining_balance);
        $wasAlreadyPaid = $currentRemaining <= 0 && strtolower((string) $booking->payment_type) === 'lunas';

        if ($wasAlreadyPaid) {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('success', "Reservasi #{$booking->invoice_number} ({$booking->customer_name}) sudah berstatus LUNAS 100%.");
        }

        $hasCustomAmount = $request->filled('payment_amount');
        if ($hasCustomAmount) {
            $rawAmount = (string) $request->input('payment_amount');
            $cleanAmount = preg_match('/^\d+\.\d{2}$/', $rawAmount)
                ? (float) $rawAmount
                : (float) preg_replace('/[^\d]/', '', $rawAmount);
            $request->merge(['payment_amount' => $cleanAmount]);

            $request->validate([
                'payment_amount' => ['required', 'numeric', 'min:1'],
            ]);

            $incomingAmount = min($currentRemaining, round((float) $request->input('payment_amount')));
        } else {
            $incomingAmount = $currentRemaining;
        }

        $grandTotal = max(0.0, (float) $booking->grand_total);
        $newAmountPaid = min($grandTotal, round((float) $booking->amount_paid + $incomingAmount));
        $newRemaining = max(0.0, round($grandTotal - $newAmountPaid));
        $isNowFullyPaid = $newRemaining <= 0;

        $booking->update([
            'payment_type'      => $isNowFullyPaid ? 'lunas' : 'dp',
            'amount_paid'       => $newAmountPaid,
            'remaining_balance' => $newRemaining,
        ]);

        SyncBookingToGoogleServicesJob::dispatch($booking->fresh(['package', 'addons']));

        if ($isNowFullyPaid) {
            $emailNote = $this->sendSettlementEmailIfApplicable($booking->fresh(['package', 'addons']));

            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('success', "Pelunasan reservasi #{$booking->invoice_number} ({$booking->customer_name}) berhasil dicatat. Status pembayaran kini LUNAS 100%.{$emailNote}");
        }

        $incomingFmt = 'Rp ' . number_format($incomingAmount, 0, ',', '.');
        $remainingFmt = 'Rp ' . number_format($newRemaining, 0, ',', '.');

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Pembayaran cicilan sebesar {$incomingFmt} untuk #{$booking->invoice_number} ({$booking->customer_name}) berhasil dicatat. Sisa tagihan kini {$remainingFmt}.");
    }

    private function sendConfirmationEmailIfApplicable(Booking $booking): string
    {
        $recipientEmail = trim((string) ($booking->customer_email ?? ''));
        if ($recipientEmail === '' || $recipientEmail === '-' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return '';
        }

        try {
            Mail::to($recipientEmail)->send(new BookingConfirmedMail($booking));

            return " Email konfirmasi & Invoice PDF telah dikirim ke {$recipientEmail}.";
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email konfirmasi booking ke customer.', [
                'booking_id' => $booking->id,
                'invoice'    => $booking->invoice_number,
                'email'      => $recipientEmail,
                'error'      => $e->getMessage(),
            ]);

            return " (Catatan: Email ke {$recipientEmail} belum terkirim, cek pengaturan MAIL di .env.)";
        }
    }

    private function sendSettlementEmailIfApplicable(Booking $booking): string
    {
        $recipientEmail = trim((string) ($booking->customer_email ?? ''));
        if ($recipientEmail === '' || $recipientEmail === '-' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return '';
        }

        try {
            Mail::to($recipientEmail)->send(new BookingSettledMail($booking));

            return " Email kuitansi pelunasan (PDF) telah dikirim ke {$recipientEmail}.";
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email kuitansi pelunasan ke customer.', [
                'booking_id' => $booking->id,
                'invoice'    => $booking->invoice_number,
                'email'      => $recipientEmail,
                'error'      => $e->getMessage(),
            ]);

            return " (Catatan: Email pelunasan ke {$recipientEmail} belum terkirim, cek pengaturan MAIL di .env.)";
        }
    }
}
