<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Reports\CancellationReport;
use App\Reports\ExcelExporter;
use App\Reports\FinancialReport;
use App\Reports\OccupancyReport;
use App\Reports\RegisterReport;
use App\Reports\Report;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    /** @var array<int, class-string<Report>> */
    public const REPORTS = [
        OccupancyReport::class,
        FinancialReport::class,
        CancellationReport::class,
        RegisterReport::class,
    ];

    public function index(Request $request)
    {
        $first = collect(self::availableFor($request))->first();

        return redirect()->route('admin.reports.show', $first::key());
    }

    public function show(Request $request, string $report)
    {
        $instance = $this->resolve($request, $report);

        return view('admin.reports.show', [
            'report' => $instance,
            'data' => $instance->build(),
            'reports' => self::availableFor($request),
        ]);
    }

    public function export(Request $request, string $report, string $format, ExcelExporter $excel)
    {
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);

        $instance = $this->resolve($request, $report);
        $data = $instance->build();
        $filename = Str::slug(config('hotel.name').' '.$instance::title().' '.$instance->from()->format('Y-m-d').' '.$instance->to()->format('Y-m-d'));

        if ($format === 'xlsx') {
            return response()->download($excel->export($instance, $data), $filename.'.xlsx')->deleteFileAfterSend();
        }

        return Pdf::loadView('pdf.report', ['report' => $instance, 'data' => $data])
            ->setPaper('a4', 'landscape')
            ->download($filename.'.pdf');
    }

    /** @return array<int, class-string<Report>> */
    public static function availableFor(Request $request): array
    {
        return array_values(array_filter(
            self::REPORTS,
            fn ($class) => ! $class::managerOnly() || $request->user()->isManager(),
        ));
    }

    private function resolve(Request $request, string $key): Report
    {
        $class = collect(self::REPORTS)->first(fn ($class) => $class::key() === $key);
        abort_unless($class, 404);
        abort_if($class::managerOnly() && ! $request->user()->isManager(), 403);

        [$from, $to] = $this->period($request);

        return new $class($from, $to);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function period(Request $request): array
    {
        try {
            $from = CarbonImmutable::parse($request->query('du', now()->startOfMonth()->toDateString()))->startOfDay();
            $to = CarbonImmutable::parse($request->query('au', now()->endOfMonth()->toDateString()))->startOfDay();
        } catch (\Throwable) {
            $from = CarbonImmutable::now()->startOfMonth();
            $to = CarbonImmutable::now()->endOfMonth()->startOfDay();
        }

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        // Keep reports bounded so a typo cannot scan years of data.
        if ($from->diffInDays($to) > 366) {
            $to = $from->addDays(366);
        }

        return [$from, $to];
    }
}
