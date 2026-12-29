<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Restaurant;
use App\Services\Reports\ReportLabels;
use App\Services\Reports\ReportSummarizer;
use App\Services\Reports\WeeklyReport;
use App\Services\Reports\WeeklyReports;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // Only the restaurants this user may see that have the reports module; an unknown or foreign
        // ?r= falls back to the first.
        $restaurants = $request->user()->accessibleRestaurants()->filter(fn (Restaurant $r) => $r->hasModule('reports') && $request->user()->allows('manage', $r))->values();
        $restaurant = $restaurants->firstWhere('slug', $request->query('r')) ?? $restaurants->first();
        abort_unless($restaurant, 404);

        $current = WeeklyReport::weekStart($restaurant);
        $stored = Report::where('restaurant_id', $restaurant->id)->orderByDesc('period_start')->get()
            ->keyBy(fn (Report $r) => $r->period_start->toDateString());

        // This week, the last 8 weeks, and any older stored reports.
        $starts = [$current];
        for ($i = 0; $i < 8; $i++) {
            $starts[] = WeeklyReport::previousWeekStart($restaurant, end($starts));
        }
        $weeks = collect($starts)->map->toDateString()
            ->merge($stored->keys())->unique()->sortDesc()->values()
            ->map(fn ($start) => [
                'start' => $start,
                'label' => $stored->get($start)?->data['period']['label'] ?? self::label($restaurant, $start),
                'current' => $start === $current->toDateString(),
                'report' => $stored->get($start),
            ]);

        return view('admin.reports.index', [
            'restaurants' => $restaurants,
            'restaurant' => $restaurant,
            'weeks' => $weeks,
            'recipients' => Report::recipientsFor($restaurant),
            'sendDay' => WeeklyReport::sendDay($restaurant),
            'summaries' => app(ReportSummarizer::class)->enabled(),
        ]);
    }

    private static function label(Restaurant $restaurant, string $week): string
    {
        $start = CarbonImmutable::parse($week, $restaurant->timezone);

        return WeeklyReport::label($start, WeeklyReport::weekEnd($restaurant, $start)->subDay());
    }

    public function show(Restaurant $restaurant, string $week, WeeklyReport $builder)
    {
        $start = WeeklyReport::weekStart($restaurant, $week);
        if ($start->toDateString() !== $week) {
            return redirect()->route('admin.reports.show', [$restaurant, $start->toDateString()]);
        }

        $report = $this->stored($restaurant, $start);
        $next = WeeklyReport::weekEnd($restaurant, $start);

        return view('admin.reports.show', [
            'restaurant' => $restaurant,
            'report' => $report,
            'd' => $report?->data ?? $builder->build($restaurant, $start),
            'summary' => $report?->summary,
            'recipients' => Report::recipientsFor($restaurant),
            'summaries' => app(ReportSummarizer::class)->enabled(),
            'prev' => WeeklyReport::previousWeekStart($restaurant, $start)->toDateString(),
            'next' => $next->lessThanOrEqualTo(WeeklyReport::weekStart($restaurant)) ? $next->toDateString() : null,
        ]);
    }

    public function generate(Request $request, Restaurant $restaurant, string $week, WeeklyReports $reports)
    {
        $report = $reports->generate($restaurant, WeeklyReport::weekStart($restaurant, $week), summary: $request->boolean('summary'));

        $status = 'Reporte actualizado.';
        if ($report->summary_error) {
            $status .= ' No se pudo escribir el resumen: '.$report->summary_error;
        }

        return redirect()->route('admin.reports.show', [$restaurant, $report->period_start->toDateString()])->with('status', $status);
    }

    public function send(Restaurant $restaurant, string $week, WeeklyReports $reports)
    {
        $start = WeeklyReport::weekStart($restaurant, $week);
        $report = $this->stored($restaurant, $start) ?? $reports->generate($restaurant, $start);

        $back = redirect()->route('admin.reports.show', [$restaurant, $start->toDateString()]);

        return $reports->send($report)
            ? $back->with('status', 'Reporte enviado a '.$report->recipients.'.')
            : $back->withErrors(['email' => 'No se pudo enviar: '.$report->email_error]);
    }

    public function recipients(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate(['report_email' => ['nullable', 'string', 'max:255']]);
        $emails = array_values(array_filter(array_map('trim', explode(',', (string) ($data['report_email'] ?? '')))));
        foreach ($emails as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                return back()->withErrors(['report_email' => "Correo no válido: {$email}"])->withInput();
            }
        }
        $restaurant->update(['report_email' => $emails ? implode(', ', $emails) : null]);

        return back()->with('status', 'Destinatarios guardados: '.implode(', ', Report::recipientsFor($restaurant)).'.');
    }

    public function json(Restaurant $restaurant, string $week, WeeklyReport $builder)
    {
        $start = WeeklyReport::weekStart($restaurant, $week);
        $report = $this->stored($restaurant, $start);
        $data = $report?->data ?? $builder->build($restaurant, $start);
        $data['summary'] = $report?->summary;

        return response()->json($data, 200, [
            'Content-Disposition' => "attachment; filename=\"reporte-{$restaurant->slug}-{$start->toDateString()}.json\"",
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /** One table per CSV (Excel-friendly: UTF-8 BOM). ?tabla=meseros|sucursales|preguntas|dias|clics|mensajes */
    public function csv(Request $request, Restaurant $restaurant, string $week, WeeklyReport $builder): StreamedResponse
    {
        $start = WeeklyReport::weekStart($restaurant, $week);
        $d = $this->stored($restaurant, $start)?->data ?? $builder->build($restaurant, $start);
        $table = (string) $request->query('tabla', 'meseros');

        [$header, $rows] = match ($table) {
            'meseros', 'sucursales' => [
                [$table === 'meseros' ? 'Mesero' : 'Sucursal', 'Visitas', 'Chip', 'QR', 'Encuestas', 'Calificaciones', 'Promedio', 'Calificaciones 1-2', 'Se presentó (% sí)', 'Clics a reseñas', 'Mensajes'],
                array_map(fn ($r) => [$r['name'], $r['visits'], $r['tap'], $r['scan'], $r['responses'], $r['ratings'], $r['rating_avg'],
                    $r['low_ratings'], $r['intro_yes_share'] === null ? null : round(100 * $r['intro_yes_share']), $r['review_clicks'], $r['messages']],
                    $d[$table === 'meseros' ? 'waiters' : 'branches']),
            ],
            'preguntas' => [
                ['Pregunta', 'Tipo', 'Respuestas', 'Promedio', '1', '2', '3', '4', '5', '% sí', 'Opciones'],
                array_map(fn ($q) => [$q['prompt'], $q['type'], $q['answers'], $q['avg'] ?? null,
                    ...array_values($q['distribution'] ?? [null, null, null, null, null]),
                    isset($q['yes_share']) ? round(100 * $q['yes_share']) : null,
                    isset($q['choices']) ? collect($q['choices'])->map(fn ($c) => "{$c['label']}: {$c['count']}")->implode('; ') : null],
                    $d['survey']['questions']),
            ],
            'dias' => [['Fecha', 'Día', 'Visitas'], array_map(fn ($x) => [$x['date'], $x['weekday'], $x['visits']], $d['visits']['by_day'])],
            'clics' => [['Destino', 'Clics'], collect($d['clicks']['by_target'])->map(fn ($n, $t) => [ReportLabels::target($t), $n])->values()->all()],
            'mensajes' => [['Fecha', 'Sucursal', 'Mesero', 'Mensaje', 'Dejó contacto'],
                array_map(fn ($m) => [$m['at'], $m['branch'], $m['waiter'], $m['message'], $m['has_contact'] ? 'sí' : 'no'], $d['messages'])],
            default => abort(404),
        };

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => self::cell($v), $row), escape: '');
            }
            fclose($out);
        }, "reporte-{$restaurant->slug}-{$start->toDateString()}-{$table}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formulas in diner-written text (CSV injection). */
    private static function cell(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }

    private function stored(Restaurant $restaurant, CarbonImmutable $start): ?Report
    {
        return Report::where('restaurant_id', $restaurant->id)->whereDate('period_start', $start->toDateString())->first();
    }
}
