<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BookingConfirmationEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_confirming_booking_with_valid_email_sends_confirmation_mail_with_pdf_attachment(): void
    {
        Mail::fake();
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/11/MAIL01',
            'customer_name'      => 'MUCHAMAD RIZQI PRATAMA & AMANDA',
            'customer_phone'     => '081391497365',
            'customer_email'     => 'trizqi711@gmail.com',
            'event_date'         => now()->addMonths(2)->format('Y-m-d'),
            'event_end_date'     => now()->addMonths(2)->addDays(2)->format('Y-m-d'),
            'duration_days'      => 3,
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 5000000,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 1500000,
            'remaining_balance'  => 3500000,
            'payment_type'       => 'dp',
            'payment_proof_path' => 'proofs/dummy.jpg',
            'status'             => 'pending_verification',
        ]);

        $response = $this->actingAs($owner)->post(route('admin.bookings.confirm', $booking->id));

        $response->assertRedirect(route('admin.bookings.index', ['booking_id' => $booking->id]));
        $response->assertSessionHas('success');
        $this->assertEquals('confirmed', $booking->fresh()->status);

        Mail::assertSent(BookingConfirmedMail::class, function (BookingConfirmedMail $mail) {
            $html = $mail->render();
            $attachments = $mail->attachments();

            return $mail->hasTo('trizqi711@gmail.com')
                && str_contains($html, 'NKB/11/MAIL01')
                && str_contains($html, 'MUCHAMAD RIZQI PRATAMA &amp; AMANDA')
                && str_contains($html, 'H+1 setelah acara selesai')
                && count($attachments) === 1;
        });
    }

    public function test_confirming_booking_without_email_or_invalid_email_succeeds_safely_without_sending_mail(): void
    {
        Mail::fake();
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        foreach ([null, '', '-', 'bukan-email-valid'] as $idx => $emailValue) {
            $booking = Booking::create([
                'invoice_number'     => "NKB/11/NOEMAIL{$idx}",
                'customer_name'      => "KLIEN TANPA EMAIL {$idx}",
                'customer_phone'     => '08123456789' . $idx,
                'customer_email'     => $emailValue,
                'event_date'         => now()->addMonths(2)->addDays($idx * 3)->format('Y-m-d'),
                'package_id'         => $package->id,
                'package_name'       => $package->name,
                'package_price'      => $package->base_price,
                'addon_total_price'  => 0,
                'grand_total'        => $package->base_price,
                'amount_paid'        => $package->base_price,
                'remaining_balance'  => 0,
                'payment_type'       => 'lunas',
                'payment_proof_path' => 'proofs/dummy.jpg',
                'status'             => 'pending_verification',
            ]);

            $response = $this->actingAs($owner)->post(route('admin.bookings.confirm', $booking->id));

            $response->assertRedirect(route('admin.bookings.index', ['booking_id' => $booking->id]));
            $response->assertSessionHas('success');
            $this->assertEquals('confirmed', $booking->fresh()->status);
        }

        Mail::assertNothingSent();
    }

    public function test_confirming_booking_still_succeeds_even_if_smtp_transport_throws_exception(): void
    {
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/11/SMTPERR',
            'customer_name'      => 'KLIEN SMTP ERROR',
            'customer_phone'     => '081234567899',
            'customer_email'     => 'client@example.com',
            'event_date'         => now()->addMonths(3)->format('Y-m-d'),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => $package->base_price,
            'addon_total_price'  => 0,
            'grand_total'        => $package->base_price,
            'amount_paid'        => $package->base_price,
            'remaining_balance'  => 0,
            'payment_type'       => 'lunas',
            'payment_proof_path' => 'proofs/dummy.jpg',
            'status'             => 'pending_verification',
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with('client@example.com')
            ->andThrow(new \RuntimeException('SMTP connection refused'));

        $response = $this->actingAs($owner)->post(route('admin.bookings.confirm', $booking->id));

        $response->assertRedirect(route('admin.bookings.index', ['booking_id' => $booking->id]));
        $response->assertSessionHas('success');
        $this->assertEquals('confirmed', $booking->fresh()->status);
    }
}
