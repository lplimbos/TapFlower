<?php

namespace App\Console\Commands;

use App\Mail\VisitAlert;
use App\Models\Alert;
use App\Models\Card;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Models\Waiter;
use App\Services\Alerts;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends pending alerts, one email per diner visit (low ratings and manager messages together).
 * Runs every minute from the scheduler. Waits a short grace period first, then re-reads the
 * visit's current answers: a rating raised in the meantime is no longer reported.
 */
class SendAlerts extends Command
{
    protected $signature = 'tapflower:send-alerts';
    protected $description = 'Email pending low-rating and "tell the manager" alerts';

    /**
     * Minutes to wait before retrying a failed send, by attempts so far: a mail server that is
     * down for a few hours still gets the alert out (about 16 hours of tries in all). After the
     * last one the alert stays "failed" and the admin dashboard says so.
     */
    public const RETRY_MINUTES = [1 => 5, 2 => 15, 3 => 30, 4 => 60, 5 => 120, 6 => 240, 7 => 480];
    public const MAX_ATTEMPTS = 8;

    public static function retryAt(Alert $alert): \Illuminate\Support\Carbon
    {
        return $alert->updated_at->copy()->addMinutes(self::RETRY_MINUTES[$alert->attempts] ?? 480);
    }

    public function handle(): int
    {
        // One email per visit, sent once the visit's NEWEST open alert has waited the grace period,
        // so a rating and a message sent seconds apart go out together (and only once).
        $cutoff = now()->subSeconds((int) config('tapflower.alert_grace_seconds'));
        $ready = Alert::query()
            ->where(fn ($q) => $q->where('status', 'pending')
                ->orWhere(fn ($q) => $q->where('status', 'failed')->where('attempts', '<', self::MAX_ATTEMPTS)))
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Alert $a) => $a->restaurant_id.'|'.$a->session_token)
            ->filter(fn (Collection $alerts) => $alerts->max('updated_at') <= $cutoff
                && $alerts->where('status', 'failed')->every(fn (Alert $a) => self::retryAt($a) <= now()));

        $sent = 0;
        foreach ($ready as $alerts) {
            $sent += $this->sendVisit($alerts) ? 1 : 0;
        }
        $this->info("Alertas enviadas: {$sent}");

        return self::SUCCESS;
    }

    /** @param Collection<int, Alert> $alerts */
    private function sendVisit(Collection $alerts): bool
    {
        $first = $alerts->first();
        $restaurant = Restaurant::find($first->restaurant_id);
        $sid = $first->session_token;

        $answers = SurveyAnswer::where('session_token', $sid)->where('restaurant_id', $first->restaurant_id)->orderBy('id')->get();
        $questions = SurveyQuestion::whereIn('id', $answers->pluck('question_id'))->get()->keyBy('id');
        $low = $answers->filter(fn ($a) => ($questions[$a->question_id]->type ?? null) === 'rating' && $a->value_int !== null && $a->value_int <= Alerts::LOW_SCORE_MAX);
        // A later message from a visit that was already emailed: don't report the same low ratings again.
        $lastSent = Alert::where('restaurant_id', $first->restaurant_id)->where('session_token', $sid)->where('status', 'sent')->max('sent_at');
        if ($lastSent) {
            $low = $low->filter(fn ($a) => $a->answered_at === null || $a->answered_at > \Illuminate\Support\Carbon::parse($lastSent));
        }
        $messages = ManagerMessage::where('session_token', $sid)->where('restaurant_id', $first->restaurant_id)->whereNull('alerted_at')->orderBy('id')->get();

        if (! $restaurant || ($low->isEmpty() && $messages->isEmpty())) {
            $alerts->each(fn (Alert $a) => $a->forceFill(['status' => 'cancelled'])->save());

            return false;
        }

        $mail = new VisitAlert($this->alertContext($restaurant, $answers, $questions, $low, $messages, $sid));
        try {
            Mail::to(array_values(array_filter(array_map('trim', explode(',', (string) $first->recipient)))))->send($mail);
        } catch (Throwable $e) {
            $alerts->each(fn (Alert $a) => $a->forceFill([
                'status' => 'failed',
                'attempts' => $a->attempts + 1,
                'error' => mb_substr($e->getMessage(), 0, 1000),
            ])->save());
            $this->error("No se pudo enviar la alerta {$first->id}: {$e->getMessage()}");

            return false;
        }

        $alerts->each(fn (Alert $a) => $a->forceFill(['status' => 'sent', 'sent_at' => now(), 'subject' => $mail->subjectLine(), 'error' => null])->save());
        ManagerMessage::whereIn('id', $messages->pluck('id'))->update(['alerted_at' => now()]);

        return true;
    }

    private function alertContext(Restaurant $restaurant, Collection $answers, Collection $questions, Collection $low, Collection $messages, string $sid): array
    {
        $tz = $restaurant->timezone ?: 'America/Mexico_City';
        $source = $answers->first() ?? $messages->first();
        $view = Event::where('session_token', $sid)->whereIn('type', ['tap', 'scan', 'visit'])->first();
        $branchId = $source->branch_id ?? $view?->branch_id;
        $waiterId = $source->waiter_id ?? $view?->waiter_id;
        $cardId = $source->card_id ?? $view?->card_id;
        $prompt = fn ($a) => $questions[$a->question_id]->prompt['es'] ?? $questions[$a->question_id]->key ?? '?';
        $when = collect([$answers->min('answered_at'), $messages->min('created_at')])->filter()->min();

        return [
            'restaurant' => $restaurant->name,
            'branch' => $branchId ? $restaurant->branches()->whereKey($branchId)->value('name') : null,
            'waiter' => $waiterId ? Waiter::whereKey($waiterId)->value('name') : null,
            'per_waiter' => $restaurant->hasModule('waiters'),
            'card' => $cardId ? Card::whereKey($cardId)->value('code') : null,
            'via' => match ($view?->type) { 'tap' => 'chip NFC', 'scan' => 'código QR', 'visit' => 'enlace', default => null },
            'when' => $when ? \Illuminate\Support\Carbon::parse($when)->timezone($tz)->locale('es')->translatedFormat('l j \d\e F, H:i') : null,
            'language' => $source->locale ?? null,
            'low' => $low->map(fn ($a) => ['question' => $prompt($a), 'score' => (int) $a->value_int])->values()->all(),
            'others' => $answers->diff($low)->map(fn ($a) => ['question' => $prompt($a), 'answer' => $this->answerText($a, $questions[$a->question_id] ?? null)])->values()->all(),
            'messages' => $messages->map(fn ($m) => [
                'text' => $m->message,
                'name' => $m->contact_name,
                'phone' => $m->contact_phone,
                'email' => $m->contact_email,
            ])->all(),
        ];
    }

    private function answerText(SurveyAnswer $a, ?SurveyQuestion $q): string
    {
        return match ($q?->type) {
            'rating' => $a->value_int.'/5',
            'yesno' => $a->value_int ? 'Sí' : 'No',
            'choice' => ($q->choices(withHidden: true)[$a->value_text]['es'] ?? $a->value_text).($a->value_other ? ": {$a->value_other}" : ''),
            default => (string) $a->value_text,
        };
    }
}
