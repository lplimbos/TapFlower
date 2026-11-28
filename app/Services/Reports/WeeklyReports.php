<?php

namespace App\Services\Reports;

use App\Mail\WeeklyReportMail;
use App\Models\Report;
use App\Models\Restaurant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Builds, stores and emails weekly reports (one row per restaurant and week). */
class WeeklyReports
{
    public function __construct(private WeeklyReport $builder, private ReportSummarizer $summarizer) {}

    /**
     * Build (or rebuild) the stored report for the week starting $weekStart.
     * $summary: also ask Claude for the summary (kept from the previous build otherwise).
     */
    public function generate(Restaurant $restaurant, CarbonImmutable $weekStart, bool $summary = true): Report
    {
        $data = $this->builder->build($restaurant, $weekStart);

        // whereDate: SQLite stores the date as "Y-m-d 00:00:00", so a plain equality would miss it.
        $report = Report::where('restaurant_id', $restaurant->id)->whereDate('period_start', $data['period']['start'])->first()
            ?? new Report(['restaurant_id' => $restaurant->id, 'period_start' => $data['period']['start']]);
        $report->fill([
            'period_end' => $data['period']['end'],
            'data' => $data,
            'generated_at' => now(),
        ]);

        if ($summary && $this->summarizer->enabled()) {
            try {
                $report->summary = $this->summarizer->summarize($data);
                $report->summary_model = $this->summarizer->model();
                $report->summary_error = null;
            } catch (Throwable $e) {
                Log::warning('Weekly report summary failed', ['restaurant' => $restaurant->slug, 'error' => $e->getMessage()]);
                $report->summary_error = mb_substr($e->getMessage(), 0, 1000);
            }
        }

        $report->save();

        return $report;
    }

    /** Email the report to the restaurant's report recipients. Returns false (and records why) on failure. */
    public function send(Report $report): bool
    {
        $recipients = Report::recipientsFor($report->restaurant);
        if ($recipients === []) {
            $report->update(['email_error' => 'Sin destinatarios válidos.']);

            return false;
        }

        try {
            Mail::to($recipients)->send(new WeeklyReportMail($report));
        } catch (Throwable $e) {
            Log::error('Weekly report email failed', ['report' => $report->id, 'error' => $e->getMessage()]);
            $report->update(['email_error' => mb_substr($e->getMessage(), 0, 1000)]);

            return false;
        }

        $report->update(['emailed_at' => now(), 'recipients' => implode(', ', $recipients), 'email_error' => null]);

        return true;
    }
}
