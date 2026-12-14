<?php

declare(strict_types=1);

namespace App\Modules\Reports\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Reports\Queries\AttendanceReportQuery;
use App\Modules\Reports\Queries\MembershipReportQuery;
use App\Modules\Reports\Queries\RevenueReportQuery;
use App\Modules\Reports\Services\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private readonly RevenueReportQuery $revenue,
        private readonly AttendanceReportQuery $attendance,
        private readonly MembershipReportQuery $memberships,
        private readonly ReportExportService $exports,
    ) {}

    public function revenue(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);

        return response()->json(['data' => $this->revenue->get($from, $to)]);
    }

    public function attendance(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);

        return response()->json(['data' => $this->attendance->get($from, $to)]);
    }

    public function memberships(Request $request): JsonResponse
    {
        [$from, $to] = $this->period($request);

        return response()->json(['data' => $this->memberships->get($from, $to)]);
    }

    /** Stream a report table as CSV or Excel-compatible SpreadsheetML. */
    public function export(Request $request, string $report): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $data = match ($report) {
            'revenue' => $this->revenue->get($from, $to),
            'attendance' => $this->attendance->get($from, $to),
            'memberships' => $this->memberships->get($from, $to),
            default => abort(404),
        };

        $table = (string) $request->query('table', match ($report) {
            'revenue' => 'monthly',
            'attendance' => 'per_day',
            default => 'by_plan',
        });

        $rows = $data[$table] ?? [];
        if ($rows !== [] && ! array_is_list($rows)) {
            $rows = collect($rows)
                ->map(fn ($value, $key): array => [
                    'key' => (string) $key,
                    'value' => is_array($value) ? json_encode($value) : $value,
                ])
                ->values()
                ->all();
        }

        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';

        return $this->exports->response($rows, "{$report}-{$table}", $format);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function period(Request $request): array
    {
        $from = $request->date('from')?->toDateString() ?? today()->subMonths(5)->startOfMonth()->toDateString();
        $to = $request->date('to')?->toDateString() ?? today()->toDateString();

        return [$from, $to];
    }
}
