<?php

namespace App\Mail;

use App\Models\Report;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The weekly report email: summary, key numbers, pain points, waiters, messages. */
class WeeklyReportMail extends Mailable
{
    public function __construct(public Report $report) {}

    public function envelope(): Envelope
    {
        $d = $this->report->data;

        return new Envelope(subject: "Reporte semanal · {$d['restaurant']['name']} · {$d['period']['label']}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.weekly-report',
            text: 'mail.weekly-report-text',
            with: ['d' => $this->report->data, 'summary' => $this->report->summary],
        );
    }
}
