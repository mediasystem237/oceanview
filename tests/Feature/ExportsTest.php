<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportsTest extends TestCase
{
    use RefreshDatabase;

    private array $period = ['du' => '2026-06-01', 'au' => '2026-06-30'];

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class) || ! class_exists(IOFactory::class)) {
            $this->markTestSkipped('Librairies d\'export non installées (composer require phpoffice/phpspreadsheet barryvdh/laravel-dompdf).');
        }
    }

    private function seedFinancialData(): BookingRequest
    {
        $booking = BookingRequest::factory()->create(['status' => 'checked_out', 'name' => 'Client Export', 'check_in' => '2026-06-03', 'check_out' => '2026-06-06', 'total_amount' => 60000]);
        Payment::factory()->create(['booking_request_id' => $booking->id, 'amount' => 45000, 'method' => 'orange_money', 'paid_at' => '2026-06-03']);

        return $booking;
    }

    public function test_every_report_exports_to_pdf(): void
    {
        $this->seedFinancialData();
        $manager = User::factory()->create();

        foreach (['occupation', 'financier', 'annulations', 'registre'] as $key) {
            $response = $this->actingAs($manager)->get(route('admin.reports.export', [$key, 'pdf'] + $this->period));
            $response->assertOk();
            $response->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_financial_report_exports_to_excel_with_real_numbers(): void
    {
        $this->seedFinancialData();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.reports.export', ['financier', 'xlsx'] + $this->period));

        $response->assertOk();
        $file = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($file);

        $this->assertSame(['Synthèse', 'Encaissements par mode de paiem', 'Détail des encaissements', 'Extras par catégorie', 'Reste à encaisser'], $spreadsheet->getSheetNames());

        $methods = $spreadsheet->getSheet(1);
        $this->assertSame('Orange Money', $methods->getCell('A2')->getValue());
        $this->assertEquals(45000, $methods->getCell('C2')->getValue());

        $balances = $spreadsheet->getSheetByName('Reste à encaisser');
        $this->assertSame('Client Export', $balances->getCell('B2')->getValue());
        $this->assertEquals(15000, $balances->getCell('J2')->getValue());
    }

    public function test_staff_cannot_export_financial_report_but_can_export_register(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.reports.export', ['financier', 'xlsx'] + $this->period))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.reports.export', ['registre', 'pdf'] + $this->period))->assertOk();
    }

    public function test_unknown_format_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.reports.export', ['occupation', 'docx'] + $this->period))->assertNotFound();
    }

    public function test_payment_receipt_downloads_as_pdf(): void
    {
        $booking = $this->seedFinancialData();
        $payment = $booking->payments()->first();

        $response = $this->actingAs(User::factory()->staff()->create())->get(route('admin.payments.receipt', [$booking, $payment]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString($payment->receiptNumber(), $response->headers->get('content-disposition'));
    }
}
