<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use App\Reports\CancellationReport;
use App\Reports\FinancialReport;
use App\Reports\OccupancyReport;
use App\Reports\RegisterReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $from;

    private CarbonImmutable $to;

    protected function setUp(): void
    {
        parent::setUp();
        // A fixed 10-day window: 1 → 10 June 2026.
        $this->from = CarbonImmutable::parse('2026-06-01');
        $this->to = CarbonImmutable::parse('2026-06-10');
    }

    public function test_occupancy_counts_sold_nights_inside_the_period_and_prorates_revenue(): void
    {
        $unit = Unit::factory()->create(['type' => 'appartement', 'price_per_night' => 20000]);
        Unit::factory()->create(['type' => 'appartement']);

        // 4 nights, 2 of them inside the window (9 and 10 June).
        BookingRequest::factory()->create([
            'unit_id' => $unit->id, 'status' => 'checked_out',
            'check_in' => '2026-06-09', 'check_out' => '2026-06-13', 'total_amount' => 80000,
        ]);
        // Cancelled stays never count.
        BookingRequest::factory()->create([
            'unit_id' => $unit->id, 'status' => 'cancelled',
            'check_in' => '2026-06-02', 'check_out' => '2026-06-05', 'total_amount' => 60000,
        ]);

        $data = (new OccupancyReport($this->from, $this->to))->build();
        $row = $data['tables'][0]['rows'][0];

        $this->assertSame(10, $row[2]);
        $this->assertSame(2, $row[3]);
        $this->assertSame('20,0 %', $row[4]);
        $this->assertEquals(40000, $row[5]);
        $this->assertSame('2 / 20', $data['summary']['Nuitées vendues']);
    }

    public function test_financial_report_groups_payments_by_method_and_lists_balances(): void
    {
        $booking = BookingRequest::factory()->create(['status' => 'checked_in', 'check_in' => '2026-06-03', 'check_out' => '2026-06-06', 'total_amount' => 60000]);
        Payment::factory()->create(['booking_request_id' => $booking->id, 'amount' => 20000, 'method' => 'mtn_momo', 'paid_at' => '2026-06-02']);
        Payment::factory()->create(['booking_request_id' => $booking->id, 'amount' => 10000, 'method' => 'cash', 'paid_at' => '2026-06-04']);
        Payment::factory()->refund()->create(['booking_request_id' => $booking->id, 'amount' => 5000, 'method' => 'cash', 'paid_at' => '2026-06-05']);
        Payment::factory()->create(['booking_request_id' => $booking->id, 'amount' => 999, 'paid_at' => '2026-07-01']);

        $data = (new FinancialReport($this->from, $this->to))->build();

        $this->assertSame('30 000 FCFA', $data['summary']['Encaissé']);
        $this->assertSame('5 000 FCFA', $data['summary']['Remboursé']);
        $total = collect($data['tables'][0]['rows'])->last();
        $this->assertSame(['Total', 3, 30000.0, 5000.0, 25000.0], $total);
        // Balance uses every payment, including the one after the period.
        $outstanding = collect($data['tables'])->firstWhere('title', 'Reste à encaisser');
        $this->assertEquals(60000 - 25000 - 999, $outstanding['rows'][0][9]);
    }

    public function test_cancellation_report_counts_no_shows_and_kept_deposits(): void
    {
        $noShow = BookingRequest::factory()->create(['status' => 'no_show', 'check_in' => '2026-06-04', 'check_out' => '2026-06-06', 'total_amount' => 40000, 'no_show_at' => '2026-06-05 10:00:00']);
        Payment::factory()->create(['booking_request_id' => $noShow->id, 'amount' => 12000]);
        BookingRequest::factory()->create(['status' => 'cancelled', 'cancelled_by' => 'guest', 'cancellation_reason' => 'Voyage reporté', 'check_in' => '2026-06-08', 'check_out' => '2026-06-09', 'total_amount' => 20000, 'cancelled_at' => '2026-06-06 09:00:00']);
        BookingRequest::factory()->create(['status' => 'checked_out', 'check_in' => '2026-06-02', 'check_out' => '2026-06-03']);

        $data = (new CancellationReport($this->from, $this->to))->build();

        $this->assertSame(1, $data['summary']['No-shows']);
        $this->assertSame(1, $data['summary']['Annulations']);
        $this->assertSame('33,3 %', $data['summary']['Taux de no-show']);
        $this->assertSame('48 000 FCFA', $data['summary']['Montant non perçu']);
        $this->assertSame('12 000 FCFA', $data['summary']['Acomptes conservés (net)']);
        $this->assertSame('Voyage reporté', $data['tables'][1]['rows'][0][0]);
    }

    public function test_register_lists_only_guests_who_actually_stayed(): void
    {
        BookingRequest::factory()->create(['status' => 'checked_out', 'name' => 'Client Hébergé', 'check_in' => '2026-06-02', 'check_out' => '2026-06-04', 'guest_id_type' => 'passport', 'guest_id_number' => 'X123', 'checked_in_at' => '2026-06-02 15:00:00']);
        BookingRequest::factory()->create(['status' => 'confirmed', 'name' => 'Pas Encore Arrivé', 'check_in' => '2026-06-05', 'check_out' => '2026-06-07']);

        $data = (new RegisterReport($this->from, $this->to))->build();
        $rows = $data['tables'][0]['rows'];

        $this->assertCount(1, $rows);
        $this->assertSame('Client Hébergé', $rows[0][1]);
        $this->assertSame('Passeport', $rows[0][3]);
        $this->assertSame(0, $data['summary']['Pièce d\'identité manquante']);
    }

    public function test_report_pages_render_and_respect_roles(): void
    {
        $manager = User::factory()->create();
        $staff = User::factory()->staff()->create();
        $period = ['du' => '2026-06-01', 'au' => '2026-06-10'];

        foreach (['occupation', 'financier', 'annulations', 'registre'] as $key) {
            $this->actingAs($manager)->get(route('admin.reports.show', [$key] + $period))->assertOk();
        }

        $this->actingAs($staff)->get(route('admin.reports.show', ['financier'] + $period))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.reports.show', ['registre'] + $period))->assertOk();
        $this->actingAs($staff)->get(route('admin.reports.index'))->assertRedirect(route('admin.reports.show', 'registre'));
        $this->actingAs($manager)->get(route('admin.reports.show', 'inconnu'))->assertNotFound();
    }

    public function test_invalid_period_falls_back_and_is_bounded(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.reports.show', ['occupation', 'du' => 'nimporte', 'au' => 'quoi']))
            ->assertOk();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.reports.show', ['occupation', 'du' => '2020-01-01', 'au' => '2026-12-31']));
        $response->assertOk();
        $this->assertTrue($response->viewData('report')->from()->diffInDays($response->viewData('report')->to()) <= 366);
    }
}
