<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class ReportTest extends TestCase
{
    private Service $consult;

    private Service $review;

    protected function setUp(): void
    {
        parent::setUp();

        $this->consult = $this->service(attributes: ['name' => 'Consultation']);
        $this->review = $this->service(attributes: ['name' => 'Review']);
        $patient = $this->patient(['name' => 'Report Patient', 'phone' => '0781 999888']);

        // Fixed historical data, inserted directly so the expected totals are known.
        $rows = [
            ['2026-10-05 09:00', $this->consult, AppointmentStatus::Completed],
            ['2026-10-05 09:30', $this->consult, AppointmentStatus::Completed],
            ['2026-10-06 09:00', $this->consult, AppointmentStatus::NoShow],
            ['2026-10-07 10:00', $this->review, AppointmentStatus::Completed],
            ['2026-10-08 10:00', $this->review, AppointmentStatus::Cancelled],
            ['2026-10-20 10:00', $this->review, AppointmentStatus::Declined],
            ['2026-09-01 10:00', $this->consult, AppointmentStatus::Completed], // outside default range
        ];

        foreach ($rows as [$start, $service, $status]) {
            $appointment = new Appointment;
            $appointment->reference = Appointment::newReference();
            $appointment->patient_id = $patient->id;
            $appointment->service_id = $service->id;
            $appointment->starts_at = CarbonImmutable::parse($start);
            $appointment->ends_at = CarbonImmutable::parse($start)->addMinutes(30);
            $appointment->status = $status;
            $appointment->save();
        }
    }

    private function filters(string $from, string $to, ?string $status = null, ?int $service = null): array
    {
        return ['from' => $this->at($from), 'to' => $this->at($to), 'status' => $status, 'service_id' => $service];
    }

    public function test_status_counts_match_records_in_range(): void
    {
        $counts = app(ReportService::class)->statusCounts($this->filters('2026-10-01', '2026-10-31'));

        $this->assertSame(3, $counts['completed']);
        $this->assertSame(1, $counts['no_show']);
        $this->assertSame(1, $counts['cancelled']);
        $this->assertSame(1, $counts['declined']);
        $this->assertSame(0, $counts['pending']);
        $this->assertSame(
            Appointment::whereBetween('starts_at', ['2026-10-01 00:00:00', '2026-10-31 23:59:59'])->count(),
            array_sum($counts)
        );
    }

    public function test_date_status_and_service_filters(): void
    {
        $reports = app(ReportService::class);

        $this->assertSame(3, $reports->query($this->filters('2026-10-05', '2026-10-06'))->count());
        $this->assertSame(3, $reports->query($this->filters('2026-09-01', '2026-10-31', 'completed', $this->consult->id))->count());
        $this->assertSame(1, $reports->query($this->filters('2026-10-01', '2026-10-31', 'completed', $this->review->id))->count());
    }

    public function test_per_service_breakdown_and_no_show_rate(): void
    {
        $rows = app(ReportService::class)->byService($this->filters('2026-10-01', '2026-10-31'))->keyBy(fn ($r) => $r->service->name);

        $this->assertSame(3, $rows['Consultation']->total);
        $this->assertSame(33.3, $rows['Consultation']->no_show_rate);
        $this->assertSame(3, $rows['Review']->total);
        $this->assertSame(2, $rows['Review']->not_held);
        $this->assertSame(0.0, $rows['Review']->no_show_rate);
    }

    public function test_daily_totals_include_empty_days(): void
    {
        $daily = app(ReportService::class)->dailyTotals($this->filters('2026-10-04', '2026-10-07'));

        $this->assertSame(['2026-10-04' => 0, '2026-10-05' => 2, '2026-10-06' => 1, '2026-10-07' => 1], $daily->all());
    }

    public function test_report_page_shows_filtered_figures(): void
    {
        $this->actingAs($this->scheduler())
            ->get(route('staff.reports.index', ['from' => '2026-10-01', 'to' => '2026-10-31', 'service_id' => $this->review->id]))
            ->assertOk()
            ->assertSee('Appointments (3)')
            ->assertDontSee('Export CSV');
    }

    public function test_invalid_report_filters_are_rejected(): void
    {
        $this->actingAs($this->scheduler())
            ->get(route('staff.reports.index', ['from' => '2026-10-31', 'to' => '2026-10-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_csv_export_contains_rows_but_no_contact_details(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('staff.reports.export', ['from' => '2026-10-01', 'to' => '2026-10-31']));

        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $lines = array_filter(explode("\n", trim($csv)));
        $this->assertCount(7, $lines); // header + 6 rows
        $this->assertStringContainsString('Report Patient', $csv);
        $this->assertStringNotContainsString('0781 999888', $csv);
        $this->assertDatabaseHas('audit_logs', ['event' => 'report.exported', 'user_id' => $admin->id]);
    }

    public function test_csv_cells_that_look_like_formulas_are_neutralised(): void
    {
        User::query()->update(['name' => '=HYPERLINK("http://evil")']);

        $csv = $this->actingAs($this->admin())->get(route('staff.reports.export', ['from' => '2026-10-01', 'to' => '2026-10-31']))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_admin_dashboard_figures_come_from_the_database(): void
    {
        $this->travelTo($this->at('2026-10-31 12:00'));
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => 30]));

        $response->assertOk();
        $this->assertSame(6, $response->viewData('total'));
        $this->assertSame(1, $response->viewData('patientCount'));
        $this->assertSame(25.0, $response->viewData('noShowRate'));
    }
}
