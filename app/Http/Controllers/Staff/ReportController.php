<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Models\Service;
use App\Services\AuditLogger;
use App\Services\ReportService;
use App\Support\Abilities;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(ReportFilterRequest $request): View
    {
        $filters = $request->filters();

        return view('staff.reports.index', [
            'filters' => $filters,
            'services' => Service::query()->orderBy('name')->pluck('name', 'id'),
            'statusCounts' => $this->reports->statusCounts($filters),
            'byService' => $this->reports->byService($filters),
            'appointments' => $this->reports->query($filters)->with(['service', 'patient'])->orderBy('starts_at')->paginate(25)->withQueryString(),
            'canExport' => $request->user()->can(Abilities::REPORTS_EXPORT),
        ]);
    }

    public function export(ReportFilterRequest $request, AuditLogger $audit): StreamedResponse
    {
        $filters = $request->filters();

        $audit->log('report.exported', null, [
            'from' => $filters['from']->toDateString(),
            'to' => $filters['to']->toDateString(),
            'status' => $filters['status'],
            'service_id' => $filters['service_id'],
        ]);

        $filename = sprintf('appointments_%s_to_%s.csv', $filters['from']->format('Ymd'), $filters['to']->format('Ymd'));
        $query = $this->reports->query($filters)->with(['service', 'patient'])->orderBy('starts_at');

        // Contact details are deliberately excluded from exports.
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Date', 'Time', 'Service', 'Patient', 'Status', 'Requested on']);

            $query->chunk(500, function ($appointments) use ($out) {
                foreach ($appointments as $appointment) {
                    fputcsv($out, array_map([self::class, 'safeCell'], [
                        $appointment->reference,
                        $appointment->starts_at->format('Y-m-d'),
                        $appointment->starts_at->format('H:i'),
                        $appointment->service->name,
                        $appointment->patient->name,
                        $appointment->status->label(),
                        $appointment->created_at->format('Y-m-d H:i'),
                    ]));
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise values a spreadsheet would interpret as a formula (CSV injection). */
    public static function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
