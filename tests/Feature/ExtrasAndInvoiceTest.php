<?php

namespace Tests\Feature;

use App\Models\BookingCharge;
use App\Models\BookingRequest;
use App\Models\Payment;
use App\Models\User;
use App\Reports\FinancialReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtrasAndInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function stay(string $status = 'checked_in'): BookingRequest
    {
        return BookingRequest::factory()->stay(-2, 1)->status($status)->create(['total_amount' => 60000, 'discount_amount' => 0]);
    }

    private function addCharge(User $user, BookingRequest $booking, array $data = [])
    {
        return $this->actingAs($user)->post(route('admin.charges.store', $booking), [
            'category' => 'restaurant',
            'description' => 'Dîner 2 couverts',
            'quantity' => 2,
            'unit_price' => 7500,
            'charged_on' => now()->toDateString(),
            ...$data,
        ]);
    }

    public function test_staff_adds_an_extra_and_it_joins_the_balance(): void
    {
        $staff = User::factory()->staff()->create();
        $booking = $this->stay();

        $this->addCharge($staff, $booking)->assertSessionHasNoErrors()->assertSessionHas('status');

        $booking->refresh();
        $this->assertSame(15000.0, $booking->extrasTotal());
        $this->assertSame(60000.0, $booking->accommodationDue());
        $this->assertSame(75000.0, $booking->amountDue());
        $this->assertSame(75000.0, $booking->balance());
        $this->assertSame($staff->id, BookingCharge::first()->created_by);
    }

    public function test_extras_are_refused_on_requests_not_yet_confirmed(): void
    {
        $booking = BookingRequest::factory()->status('pending')->create();

        $this->addCharge(User::factory()->create(), $booking)->assertSessionHas('error');
        $this->assertDatabaseCount('booking_charges', 0);
    }

    public function test_extra_validation(): void
    {
        $this->addCharge(User::factory()->create(), $this->stay(), ['quantity' => 0, 'unit_price' => '', 'category' => 'casino'])
            ->assertSessionHasErrors(['quantity', 'unit_price', 'category']);
    }

    public function test_only_a_manager_deletes_an_extra_and_it_is_traced(): void
    {
        $booking = $this->stay();
        $this->addCharge(User::factory()->staff()->create(), $booking);
        $charge = BookingCharge::firstOrFail();

        $this->actingAs(User::factory()->staff()->create())
            ->delete(route('admin.charges.destroy', [$booking, $charge]))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.charges.destroy', [$booking, $charge]))
            ->assertSessionHas('status');

        $this->assertSame(0.0, $booking->fresh()->extrasTotal());
        $this->assertTrue($booking->statusChanges()->where('note', 'like', '%Dîner 2 couverts%')->exists());
    }

    public function test_booking_page_shows_extras_and_invoice_link(): void
    {
        $booking = $this->stay();
        $this->addCharge(User::factory()->create(), $booking);

        $this->get(route('admin.booking-requests.show', $booking))
            ->assertOk()
            ->assertSee('Extras du séjour')
            ->assertSee('Dîner 2 couverts')
            ->assertSee('Facture proforma');
    }

    public function test_invoice_is_a_proforma_until_checkout_then_final(): void
    {
        $manager = User::factory()->create();
        $booking = $this->stay();
        $this->addCharge($manager, $booking);

        $proforma = $this->actingAs($manager)->get(route('admin.invoices.show', $booking));
        $proforma->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('PF-', $proforma->headers->get('content-disposition'));

        $booking->update(['status' => 'checked_out']);
        $final = $this->actingAs($manager)->get(route('admin.invoices.show', $booking));
        $this->assertStringContainsString('FA-', $final->headers->get('content-disposition'));
    }

    public function test_invoice_lists_rates_extras_and_payments(): void
    {
        $booking = $this->stay();
        $booking->update(['price_breakdown' => ['lines' => [
            ['label' => 'Tarif standard', 'nights' => 2, 'price' => 20000, 'amount' => 40000],
            ['label' => 'Week-end', 'nights' => 1, 'price' => 20000, 'amount' => 20000],
        ], 'discount_rule' => null]]);
        $manager = User::factory()->create();
        $this->addCharge($manager, $booking, ['category' => 'bar', 'description' => 'Cocktails', 'quantity' => 3, 'unit_price' => 3000]);
        Payment::factory()->create(['booking_request_id' => $booking->id, 'amount' => 30000]);

        $html = view('pdf.invoice', [
            'booking' => $booking->fresh(['unit', 'payments', 'charges']),
            'final' => false,
            'number' => 'PF-TEST',
            'accommodationLines' => [['label' => 'Hébergement — Week-end', 'quantity' => 1, 'price' => 20000.0, 'amount' => 20000.0]],
            'discountLabel' => 'Remise',
        ])->render();

        $this->assertStringContainsString('Facture proforma', $html);
        $this->assertStringContainsString('Bar — Cocktails', $html);
        $this->assertStringContainsString('69 000 FCFA', $html); // 60 000 + 9 000
        $this->assertStringContainsString('39 000 FCFA', $html); // remaining after 30 000
    }

    public function test_no_invoice_for_a_pending_request(): void
    {
        $booking = BookingRequest::factory()->status('pending')->create();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.invoices.show', $booking))
            ->assertForbidden();
    }

    public function test_financial_report_counts_extras_apart_from_accommodation_revenue(): void
    {
        $booking = $this->stay();
        $this->addCharge(User::factory()->create(), $booking);

        $report = (new FinancialReport(CarbonImmutable::today()->startOfMonth(), CarbonImmutable::today()->endOfMonth()))->build();

        $this->assertSame('15 000 FCFA', $report['summary']['Extras facturés sur la période']);
        $extrasTable = collect($report['tables'])->firstWhere('title', 'Extras par catégorie');
        $this->assertSame(['Restaurant', 1, 15000.0], $extrasTable['rows'][0]);
    }
}
