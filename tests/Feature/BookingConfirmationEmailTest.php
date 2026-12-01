<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmedMail;
use App\Mail\BookingSettledMail;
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

    public function test_settling_booking_sends_settled_mail_with_paid_pdf_and_complete_does_not_duplicate(): void
    {
        Mail::fake();
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        $booking = Booking::create([
            'invoice_number'     => 'NKB/12/SETTLE01',
            'customer_name'      => 'REZA & DIAN',
            'customer_phone'     => '085183125526',
            'customer_email'     => 'reza.dian@gmail.com',
            'event_date'         => now()->format('Y-m-d'),
            'event_end_date'     => now()->format('Y-m-d'),
            'duration_days'      => 1,
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 7000000,
            'addon_total_price'  => 0,
            'grand_total'        => 7000000,
            'amount_paid'        => 2000000,
            'remaining_balance'  => 5000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'confirmed',
        ]);

        // 1. Admin records full settlement -> sends BookingSettledMail with PDF attachment
        $this->actingAs($owner)->post(route('admin.bookings.settle', $booking->id))
            ->assertRedirect(route('admin.bookings.index', ['booking_id' => $booking->id]))
            ->assertSessionHas('success');

        Mail::assertSent(BookingSettledMail::class, function (BookingSettledMail $mail) {
            $html = $mail->render();
            $attachments = $mail->attachments();

            return $mail->hasTo('reza.dian@gmail.com')
                && str_contains($html, 'Pembayaran Lunas')
                && str_contains($html, 'LUNAS (100%)')
                && str_contains($html, 'NKB/12/SETTLE01')
                && count($attachments) === 1;
        });

        // 2. Admin later marks event complete -> must NOT send duplicate settlement email
        $this->actingAs($owner)->post(route('admin.bookings.complete', $booking->id))
            ->assertRedirect(route('admin.bookings.index', ['booking_id' => $booking->id]))
            ->assertSessionHas('success');

        Mail::assertSentCount(1);
    }

    public function test_completing_unpaid_dp_booking_sends_settled_mail_and_no_email_skips_safely(): void
    {
        Mail::fake();
        Queue::fake();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $package = Package::where('base_price', '>', 0)->first();

        // Booking with email completed directly from DP -> sends settlement email
        $withEmail = Booking::create([
            'invoice_number'     => 'NKB/12/COMP01',
            'customer_name'      => 'SELESAI LANGSUNG',
            'customer_phone'     => '081200001111',
            'customer_email'     => 'selesai@gmail.com',
            'event_date'         => now()->format('Y-m-d'),
            'event_end_date'     => now()->format('Y-m-d'),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 5000000,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 1000000,
            'remaining_balance'  => 4000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'confirmed',
        ]);

        // Booking without email settled -> skips silently without error
        $noEmail = Booking::create([
            'invoice_number'     => 'NKB/12/NOEMAILS',
            'customer_name'      => 'TANPA EMAIL LUNAS',
            'customer_phone'     => '081200002222',
            'customer_email'     => null,
            'event_date'         => now()->addDays(5)->format('Y-m-d'),
            'package_id'         => $package->id,
            'package_name'       => $package->name,
            'package_price'      => 5000000,
            'addon_total_price'  => 0,
            'grand_total'        => 5000000,
            'amount_paid'        => 1000000,
            'remaining_balance'  => 4000000,
            'payment_type'       => 'dp',
            'payment_proof_path' => '',
            'status'             => 'confirmed',
        ]);

        $this->actingAs($owner)->post(route('admin.bookings.complete', $withEmail->id))
            ->assertSessionHas('success');

        $this->actingAs($owner)->post(route('admin.bookings.settle', $noEmail->id))
            ->assertSessionHas('success');

        Mail::assertSent(BookingSettledMail::class, 1);
        Mail::assertSent(BookingSettledMail::class, fn ($m) => $m->hasTo('selesai@gmail.com'));
    }
}
