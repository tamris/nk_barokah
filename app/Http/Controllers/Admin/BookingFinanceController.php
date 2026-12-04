<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncBookingToGoogleServicesJob;
use App\Models\Booking;
use App\Models\CashFlowEntry;
use App\Models\Setting;
use App\Services\FinancialReportExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class BookingFinanceController extends Controller
{
    public function updateDiscount(Request $request, $id): RedirectResponse
    {
        $booking = Booking::with('addons')->findOrFail($id);

        if ($booking->remaining_balance <= 0 && $booking->status !== 'pending_verification') {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', "Diskon tidak dapat diubah karena invoice pesanan #{$booking->invoice_number} sudah berstatus LUNAS (Paid).");
        }

        if ($request->has('discount_amount') && !$request->has('discount_percent')) {
            $cleanDiscount = preg_replace('/[^\d]/', '', (string) $request->input('discount_amount'));
            $request->merge(['discount_amount' => $cleanDiscount !== '' ? (float) $cleanDiscount : 0]);
        }

        $validated = $request->validate([
            'discount_percent'   => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_amount'    => ['nullable', 'numeric', 'min:0'],
            'vendor_name'        => ['nullable', 'string', 'max:150'],
            'venue_address'      => ['nullable', 'string', 'max:500'],
            'address_landmark'   => ['nullable', 'string', 'max:255'],
            'event_time'         => ['nullable', 'string', 'max:100'],
            'parents_name'       => ['nullable', 'string', 'max:255'],
            'instagram_account'  => ['nullable', 'string', 'max:100'],
            'vendor_mua'         => ['nullable', 'string', 'max:150'],
            'vendor_decor'       => ['nullable', 'string', 'max:150'],
            'vendor_photo_video' => ['nullable', 'string', 'max:150'],
            'vendor_mc_wo'       => ['nullable', 'string', 'max:150'],
        ]);

        $subtotal = (float) $booking->package_price
            + (float) $booking->addon_total_price
            + (float) $booking->additional_day_charge
            + (float) ($booking->transport_fee ?? 0);

        if ($request->filled('discount_percent')) {
            $percent = max(0, min(100, (float) $validated['discount_percent']));
        } elseif ($request->filled('discount_amount')) {
            $rawDiscount = (float) ($validated['discount_amount'] ?? 0);
            $percent = $subtotal > 0 ? round(($rawDiscount / $subtotal) * 100, 2) : 0;
        } else {
            $percent = 0;
        }

        $booking->discount_percent   = $percent;
        $booking->vendor_name        = $validated['vendor_name'] ?? $booking->vendor_name;
        $booking->venue_address      = $validated['venue_address'] ?? $booking->venue_address;
        $booking->address_landmark   = $validated['address_landmark'] ?? $booking->address_landmark;
        $booking->event_time         = $validated['event_time'] ?? $booking->event_time;
        $booking->parents_name       = $validated['parents_name'] ?? $booking->parents_name;
        $booking->instagram_account  = $validated['instagram_account'] ?? $booking->instagram_account;
        $booking->vendor_mua         = $validated['vendor_mua'] ?? $booking->vendor_mua;
        $booking->vendor_decor       = $validated['vendor_decor'] ?? $booking->vendor_decor;
        $booking->vendor_photo_video = $validated['vendor_photo_video'] ?? $booking->vendor_photo_video;
        $booking->vendor_mc_wo       = $validated['vendor_mc_wo'] ?? $booking->vendor_mc_wo;
        $booking->save();

        $booking->recalculateTotals();
        SyncBookingToGoogleServicesJob::dispatch($booking);

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Diskon vendor ({$percent}%) & tagihan pesanan #{$booking->invoice_number} berhasil diperbarui!");
    }

    public function updateOwnerDiscount(Request $request, $id): RedirectResponse
    {
        $booking = Booking::with('addons')->findOrFail($id);

        if ($booking->remaining_balance <= 0 && $booking->status !== 'pending_verification') {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', "Potongan harga khusus owner tidak dapat diubah karena invoice pesanan #{$booking->invoice_number} sudah berstatus LUNAS (Paid).");
        }

        $rawDiscount = $request->input('owner_discount');
        if (is_string($rawDiscount)) {
            $cleaned = preg_replace('/[^\d]/', '', $rawDiscount);
            $rawDiscount = $cleaned !== '' ? (float) $cleaned : 0;
        } else {
            $rawDiscount = (float) ($rawDiscount ?? 0);
        }

        $booking->owner_discount = max(0, $rawDiscount);
        $booking->save();
        $booking->recalculateTotals();

        SyncBookingToGoogleServicesJob::dispatch($booking);

        $formatted = 'Rp ' . number_format((float) $booking->owner_discount, 0, ',', '.');
        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Potongan harga spesial owner ({$formatted}) untuk pesanan #{$booking->invoice_number} berhasil diperbarui!");
    }

    public function updateTransport(Request $request, $id): RedirectResponse
    {
        $booking = Booking::with('addons')->findOrFail($id);

        if ($booking->remaining_balance <= 0 && $booking->status !== 'pending_verification') {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', "Biaya transport tidak dapat diubah karena invoice pesanan #{$booking->invoice_number} sudah berstatus LUNAS (Paid).");
        }

        $validated = $request->validate([
            'delivery_distance_km' => ['nullable', 'numeric', 'min:0'],
            'transport_fee'        => ['nullable', 'string'],
        ]);

        $distance = isset($validated['delivery_distance_km'])
            ? (float) $validated['delivery_distance_km']
            : (float) $booking->delivery_distance_km;

        if ($request->filled('transport_fee')) {
            $transportFee = (float) preg_replace('/[^\d]/', '', (string) $validated['transport_fee']);
        } else {
            $transportFee = Setting::calculateTransportFee($distance);
        }

        $booking->delivery_distance_km = $distance;
        $booking->transport_fee = $transportFee;
        $booking->save();
        $booking->recalculateTotals();

        SyncBookingToGoogleServicesJob::dispatch($booking);

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Biaya transport pengiriman tenda pesanan #{$booking->invoice_number} berhasil diperbarui!");
    }

    public function storeAddon(Request $request, $id): RedirectResponse
    {
        $booking = Booking::with('addons')->findOrFail($id);

        if (!Auth::user()?->isOwner() && !in_array($booking->status, ['confirmed', 'completed'], true)) {
            abort(403, 'Field staff can only modify confirmed bookings.');
        }

        if ($booking->status === 'completed') {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', "Item tidak dapat ditambahkan karena acara pesanan #{$booking->invoice_number} sudah berstatus SELESAI (Completed).");
        }

        if ($request->has('unit_price')) {
            $rawPrice = (string) $request->input('unit_price');
            $cleanPrice = preg_match('/^\d+\.\d{2}$/', $rawPrice)
                ? (float) $rawPrice
                : (float) preg_replace('/[^\d]/', '', $rawPrice);
            $request->merge(['unit_price' => $cleanPrice]);
        }

        $validated = $request->validate([
            'addon_id'   => ['nullable', 'exists:addons,id'],
            'addon_name' => ['required', 'string', 'max:150'],
            'quantity'   => ['required', 'integer', 'min:1', 'max:9999'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $quantity = (int) $validated['quantity'];
        $unitPrice = (float) $validated['unit_price'];

        $booking->addons()->create([
            'addon_id'      => !empty($validated['addon_id']) ? $validated['addon_id'] : null,
            'addon_name'    => $validated['addon_name'],
            'unit_price'    => $unitPrice,
            'quantity'      => $quantity,
            'subtotal'      => round($quantity * $unitPrice),
            'added_by_role' => Auth::user()?->role ?? 'owner',
        ]);

        $booking->recalculateTotals();
        SyncBookingToGoogleServicesJob::dispatch($booking);

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Add-on item '{$validated['addon_name']}' ({$quantity}x) added to booking #{$booking->invoice_number}.");
    }

    public function deleteAddon(Request $request, $id, $addonId): RedirectResponse
    {
        $booking = Booking::with('addons')->findOrFail($id);

        if ($booking->status === 'completed') {
            return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
                ->with('error', "Item tidak dapat dihapus karena acara pesanan #{$booking->invoice_number} sudah berstatus SELESAI (Completed).");
        }

        $addon = $booking->addons()->findOrFail($addonId);
        $name = $addon->addon_name;

        $addon->delete();
        $booking->recalculateTotals();
        SyncBookingToGoogleServicesJob::dispatch($booking);

        return redirect()->route('admin.bookings.index', ['booking_id' => $booking->id])
            ->with('success', "Item '{$name}' berhasil dihapus dari reservasi #{$booking->invoice_number}. Tagihan telah diperbarui.");
    }

    public function storeCrewWage(Request $request, $id): RedirectResponse
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status === 'rejected') {
            return redirect()->route('admin.bookings.index', ['tab' => 'crew_wages'])
                ->with('error', __('admin.crew_wages.cancelled_blocked'));
        }

        if ($request->has('rate_per_meter')) {
            $rawRate = (string) $request->input('rate_per_meter');
            $cleanRate = preg_match('/^\d+\.\d{2}$/', $rawRate)
                ? (float) $rawRate
                : (float) preg_replace('/[^\d]/', '', $rawRate);
            $request->merge(['rate_per_meter' => $cleanRate]);
        }

        foreach (['length_m', 'width_m', 'meters'] as $dimKey) {
            if ($request->filled($dimKey)) {
                $normalized = str_replace(',', '.', trim((string) $request->input($dimKey)));
                $request->merge([$dimKey => $normalized]);
            }
        }

        $validated = $request->validate([
            'wage_type_name' => ['required', 'string', 'max:100'],
            'unit'           => ['nullable', 'string', 'max:30'],
            'length_m'       => ['nullable', 'numeric', 'min:0.1', 'max:9999'],
            'width_m'        => ['nullable', 'numeric', 'min:0.1', 'max:9999'],
            'meters'         => ['nullable', 'numeric', 'min:0.1', 'max:99999'],
            'rate_per_meter' => ['required', 'numeric', 'min:0'],
            'notes'          => ['nullable', 'string', 'max:255'],
        ]);

        $typeName = trim((string) $validated['wage_type_name']);
        $unit = trim((string) ($validated['unit'] ?? '')) ?: 'm²';
        $lengthM = isset($validated['length_m']) && $validated['length_m'] !== '' ? (float) $validated['length_m'] : null;
        $widthM = isset($validated['width_m']) && $validated['width_m'] !== '' ? (float) $validated['width_m'] : null;

        if (!empty($validated['meters']) && (float) $validated['meters'] > 0) {
            $meters = round((float) $validated['meters'], 2);
        } elseif ($lengthM !== null && $widthM !== null) {
            $meters = round($lengthM * $widthM, 2);
        } else {
            return redirect()->route('admin.bookings.index', ['tab' => 'crew_wages'])
                ->withErrors(['meters' => __('admin.crew_wages.meters_required')]);
        }

        $ratePerMeter = (float) $validated['rate_per_meter'];
        $subtotal = round($meters * $ratePerMeter);

        $booking->crewWages()->create([
            'wage_type_name' => $typeName,
            'unit'           => $unit,
            'length_m'       => $lengthM,
            'width_m'        => $widthM,
            'meters'         => $meters,
            'rate_per_meter' => $ratePerMeter,
            'subtotal'       => $subtotal,
            'notes'          => $validated['notes'] ?? null,
            'is_paid'        => false,
        ]);

        return redirect()->route('admin.bookings.index', ['tab' => 'crew_wages'])
            ->with('success', __('admin.crew_wages.added_success', [
                'type'     => $typeName,
                'meters'   => rtrim(rtrim(number_format($meters, 2, ',', '.'), '0'), ',') . ' ' . $unit,
                'subtotal' => 'Rp ' . number_format($subtotal, 0, ',', '.'),
            ]));
    }

    public function toggleCrewWagePaid($id, $wageId): RedirectResponse
    {
        $booking = Booking::findOrFail($id);
        $wage = $booking->crewWages()->findOrFail($wageId);

        $nextPaid = !$wage->is_paid;
        $wage->update([
            'is_paid' => $nextPaid,
            'paid_at' => $nextPaid ? now() : null,
        ]);

        return redirect()->route('admin.bookings.index', ['tab' => 'crew_wages'])
            ->with('success', $nextPaid
                ? __('admin.crew_wages.marked_paid', ['type' => $wage->wage_type_name])
                : __('admin.crew_wages.marked_unpaid', ['type' => $wage->wage_type_name])
            );
    }

    public function deleteCrewWage($id, $wageId): RedirectResponse
    {
        $booking = Booking::findOrFail($id);
        $wage = $booking->crewWages()->findOrFail($wageId);
        $typeName = $wage->wage_type_name;

        $wage->delete();

        return redirect()->route('admin.bookings.index', ['tab' => 'crew_wages'])
            ->with('success', __('admin.crew_wages.deleted_success', ['type' => $typeName]));
    }

    public function storeCashFlow(Request $request): RedirectResponse
    {
        if ($request->has('amount')) {
            $rawAmount = (string) $request->input('amount');
            $cleanAmount = preg_match('/^\d+\.\d{2}$/', $rawAmount)
                ? (float) $rawAmount
                : (float) preg_replace('/[^\d]/', '', $rawAmount);
            $request->merge(['amount' => $cleanAmount]);
        }

        if ($request->input('booking_id') === '' || $request->input('booking_id') === 'null') {
            $request->merge(['booking_id' => null]);
        }

        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            'type'             => ['required', 'in:income,expense'],
            'category'         => ['required', 'string', 'max:80'],
            'description'      => ['required', 'string', 'max:255'],
            'amount'           => ['required', 'numeric', 'min:1'],
            'payment_method'   => ['nullable', 'in:transfer,cash,qris'],
            'booking_id'       => ['nullable', 'exists:bookings,id'],
            'reference_code'   => ['nullable', 'string', 'max:80'],
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        CashFlowEntry::create([
            'transaction_date' => $validated['transaction_date'],
            'type'             => $validated['type'],
            'category'         => trim($validated['category']),
            'description'      => trim($validated['description']),
            'amount'           => round((float) $validated['amount']),
            'payment_method'   => $validated['payment_method'] ?? 'transfer',
            'booking_id'       => $validated['booking_id'] ?? null,
            'reference_code'   => !empty($validated['reference_code']) ? trim($validated['reference_code']) : null,
            'notes'            => !empty($validated['notes']) ? trim($validated['notes']) : null,
            'created_by'       => Auth::id(),
        ]);

        $amountFmt = 'Rp ' . number_format((float) $validated['amount'], 0, ',', '.');

        return redirect()->route('admin.bookings.index', ['tab' => 'cash_flow'])
            ->with('success', __('admin.cash_flow.added_success', [
                'desc'   => trim($validated['description']),
                'amount' => $amountFmt,
            ]));
    }

    public function deleteCashFlow($id): RedirectResponse
    {
        $entry = CashFlowEntry::findOrFail($id);
        $desc = $entry->description;
        $entry->delete();

        return redirect()->route('admin.bookings.index', ['tab' => 'cash_flow'])
            ->with('success', __('admin.cash_flow.deleted_success', ['desc' => $desc]));
    }

    public function exportFinancialExcel(Request $request, FinancialReportExcelService $excelService): Response
    {
        $validated = $request->validate([
            'period'     => ['nullable', 'in:all,this_month,last_month,this_year,custom'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date'],
        ]);

        $result = $excelService->generate(
            $validated['period'] ?? 'all',
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null
        );

        return response($result['content'], 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $result['filename'] . '"',
            'Cache-Control'       => 'max-age=0, no-cache, no-store, must-revalidate',
        ]);
    }
}
