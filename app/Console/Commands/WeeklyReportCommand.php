<?php

namespace App\Console\Commands;

use App\Models\Report;
use App\Models\Restaurant;
use App\Services\Reports\WeeklyReport;
use App\Services\Reports\WeeklyReports;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Weekly reports.
 *
 *   tapflower:weekly-report --scheduled          (hourly from the scheduler) for each active restaurant,
 *       once it is past send_time on the first day of a new week (Monday, or the restaurant's own:
 *       WeeklyReport::weekStart()) in the restaurant's time zone, build last week's report
 *       with the Claude summary and email it, once. Weeks with no activity are stored, not emailed.
 *   tapflower:weekly-report tunaazul [--week=2026-11-23] [--send] [--no-summary]
 *       build (or rebuild) one restaurant's report by hand; --week is any day of the week wanted
 *       (default: last complete week).
 */
class WeeklyReportCommand extends Command
{
    protected $signature = 'tapflower:weekly-report
        {slug? : Restaurant slug (manual run)}
        {--week= : Any date in the week to report (default: last complete week)}
        {--send : Email the report after building it}
        {--no-summary : Skip the Claude summary}
        {--scheduled : Scheduler mode: all active restaurants, last week, email once}';

    protected $description = 'Build (and optionally email) the weekly report';

    public function handle(WeeklyReports $reports): int
    {
        if ($this->option('scheduled')) {
            return $this->scheduled($reports);
        }

        $slug = $this->argument('slug');
        if (! $slug) {
            $this->error('Indique el restaurante (slug) o use --scheduled.');

            return self::INVALID;
        }
        $restaurant = Restaurant::where('slug', $slug)->first();
        if (! $restaurant) {
            $this->error("No existe el restaurante «{$slug}».");

            return self::FAILURE;
        }
        if (! $restaurant->hasModule('reports')) {
            $this->error("{$slug} no tiene el módulo de reportes semanales (actívelo en /admin/modulos).");

            return self::FAILURE;
        }

        $week = $this->option('week')
            ? WeeklyReport::weekStart($restaurant, (string) $this->option('week'))
            : WeeklyReport::lastWeekStart($restaurant);

        $report = $reports->generate($restaurant, $week, summary: ! $this->option('no-summary'));
        $this->line($this->describe($report));
        if ($report->summary_error) {
            $this->warn('Resumen: '.$report->summary_error);
        }

        if ($this->option('send')) {
            if (! $reports->send($report)) {
                $this->error('No se pudo enviar: '.$report->email_error);

                return self::FAILURE;
            }
            $this->info('Enviado a '.$report->recipients);
        }

        return self::SUCCESS;
    }

    private function scheduled(WeeklyReports $reports): int
    {
        [$h, $m] = array_map('intval', explode(':', (string) config('tapflower.report.send_time', '08:00')) + [1 => 0]);

        foreach (Restaurant::where('active', true)->orderBy('id')->get() as $restaurant) {
            if (! $restaurant->hasModule('reports')) {
                continue; // weekly reports are a paid module
            }
            $tz = $restaurant->timezone ?: 'America/Mexico_City';
            $thisWeek = WeeklyReport::weekStart($restaurant);
            if (CarbonImmutable::now($tz)->lessThan($thisWeek->setTime($h, $m))) {
                continue; // the new week's first morning, before send time: last week's report waits
            }
            $week = WeeklyReport::previousWeekStart($restaurant, $thisWeek);

            $existing = Report::where('restaurant_id', $restaurant->id)->whereDate('period_start', $week->toDateString())->first();
            if ($existing?->emailed_at) {
                continue;
            }
            $complete = $existing && $existing->generated_at->greaterThanOrEqualTo($thisWeek);
            if ($complete && $this->quiet($existing->data)) {
                continue; // already built after the week ended, nothing happened: not emailed
            }

            // Built after the week ended but the email failed: resend the stored report. Rebuilding
            // would ask Claude for a new summary every hour until the mail server is back.
            $report = $complete ? $existing : $reports->generate($restaurant, $week);
            if ($this->quiet($report->data)) {
                $this->line("{$restaurant->slug}: semana sin actividad, no se envía.");

                continue;
            }

            $sent = $reports->send($report);
            $this->line("{$restaurant->slug}: ".($sent ? "enviado a {$report->recipients}" : "error: {$report->email_error}"));
        }

        return self::SUCCESS;
    }

    private function quiet(array $data): bool
    {
        return $data['visits']['total'] === 0 && $data['messages'] === [] && $data['survey']['responses'] === 0;
    }

    private function describe(Report $report): string
    {
        $d = $report->data;

        return sprintf(
            "%s · %s\nVisitas %d · Encuestas %d · Calificación %s · Clics a reseñas %d · Mensajes %d · Puntos a atender %d · Resumen: %s",
            $d['restaurant']['name'], $d['period']['label'], $d['visits']['total'], $d['survey']['responses'],
            WeeklyReport::num($d['survey']['rating_avg']), $d['clicks']['reviews'], count($d['messages']),
            count($d['pain_points']), $report->summary ? 'sí' : 'no',
        );
    }
}
