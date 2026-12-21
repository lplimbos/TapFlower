<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Services\Alerts;
use App\Services\EventRecorder;
use App\Support\BotDetector;
use App\Support\VisitToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Diner submissions from the tap page. No session or CSRF cookie: the encrypted visit token
 * is what ties a submission to a restaurant/branch/card/waiter and to the questions shown.
 *
 * The response never depends on the answers given (no review gating): it is {"ok": true}
 * for a 1/5 and a 5/5 alike, and the page shows the same thing afterwards.
 */
class SurveyController extends Controller
{
    public function answers(Request $request, Alerts $alerts): JsonResponse
    {
        $visit = VisitToken::read($request->input('token'));
        if (! $visit) {
            return $this->invalid();
        }
        if ($this->tooMany($request, $visit, 'answers', 30, 1000)) {
            return response()->json(['ok' => false, 'error' => 'rate_limited'], 429);
        }

        $answers = $request->input('answers');
        if (! is_array($answers) || count($answers) === 0 || count($answers) > 20) {
            return $this->invalid();
        }

        $questions = SurveyQuestion::where('restaurant_id', $visit['r'])
            ->whereIn('id', $visit['q'])->get()->keyBy('id');

        $rows = [];
        foreach ($answers as $answer) {
            $question = is_array($answer) ? $questions->get((int) ($answer['q'] ?? 0)) : null;
            $value = $question ? $this->value($question, $answer['v'] ?? null, $answer['other'] ?? null) : null;
            if ($value === null) {
                return $this->invalid(); // question not shown in this visit, or a malformed value
            }
            $rows[] = [$question, $value];
        }

        $low = false;
        foreach ($rows as [$question, $value]) {
            $low = $low || ($question->type === 'rating' && $value['value_int'] <= Alerts::LOW_SCORE_MAX);
            SurveyAnswer::updateOrCreate(
                ['session_token' => $visit['sid'], 'question_id' => $question->id],
                $value + [
                    'restaurant_id' => $visit['r'],
                    'branch_id' => $visit['b'] ?? null,
                    'card_id' => $visit['c'] ?? null,
                    'waiter_id' => $visit['w'] ?? null,
                    'locale' => $visit['l'] ?? null,
                    'answered_at' => now(),
                ],
            );
        }

        if ($low) {
            $alerts->lowScore($visit); // emailed later by tapflower:send-alerts; the diner sees nothing different
        }

        return response()->json(['ok' => true]);
    }

    public function manager(Request $request, Alerts $alerts): JsonResponse
    {
        $visit = VisitToken::read($request->input('token'));
        if (! $visit) {
            return $this->invalid();
        }
        if ($this->tooMany($request, $visit, 'manager', 5, 100)) {
            return response()->json(['ok' => false, 'error' => 'rate_limited'], 429);
        }

        $data = validator($request->all(), [
            'message' => ['required', 'string', 'max:2000'],
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'website' => ['nullable', 'string', 'max:200'], // honeypot: real people leave it empty
        ]);
        if ($data->fails()) {
            return response()->json(['ok' => false, 'error' => 'invalid', 'fields' => array_keys($data->errors()->toArray())], 422);
        }
        $data = $data->validated();

        if (blank($data['website'] ?? null) && trim($data['message']) !== '') {
            ManagerMessage::create([
                'restaurant_id' => $visit['r'],
                'branch_id' => $visit['b'] ?? null,
                'card_id' => $visit['c'] ?? null,
                'waiter_id' => $visit['w'] ?? null,
                'session_token' => $visit['sid'],
                'message' => trim($data['message']),
                'contact_name' => $this->clean($data['name'] ?? null),
                'contact_phone' => $this->clean($data['phone'] ?? null),
                'contact_email' => $this->clean($data['email'] ?? null),
                'locale' => $visit['l'] ?? null,
                'ip_hash' => Event::hashIp($request->ip()),
            ]);
            $alerts->managerMessage($visit);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Click on the tap page (sent with navigator.sendBeacon, so the link itself stays direct).
     * Targets: menu, review:google, social:instagram, directions:olas-altas, call:versalles,
     * wifi, manager_open, ...
     */
    public function event(Request $request, EventRecorder $events): Response
    {
        $visit = VisitToken::read($request->input('token'));
        $target = (string) $request->input('target');
        if (! $visit || ! preg_match('/^[a-z_]{2,24}(:[a-z0-9_-]{1,40})?$/', $target)) {
            return response()->noContent(422);
        }
        if ($this->tooMany($request, $visit, 'event', 100, 3000)) {
            return response()->noContent(429);
        }
        $events->click($request, $visit, $target, Event::hashDevice($request->input('d')));

        return response()->noContent();
    }

    /** The page's anonymous phone id, sent once the page has loaded (see EventRecorder::device). */
    public function device(Request $request, EventRecorder $events): Response
    {
        $visit = VisitToken::read($request->input('token'));
        $device = Event::hashDevice($request->input('d'));
        if (! $visit || ! $device) {
            return response()->noContent(422);
        }
        if ($this->tooMany($request, $visit, 'device', 20, 3000)) {
            return response()->noContent(429);
        }
        if (! BotDetector::isBot($request)) {
            $events->device($visit, $device);
        }

        return response()->noContent();
    }

    /** Column values for an answer, or null if the value doesn't fit the question. */
    private function value(SurveyQuestion $q, mixed $v, mixed $other): ?array
    {
        switch ($q->type) {
            case 'rating':
                return is_numeric($v) && (int) $v == $v && $v >= 1 && $v <= 5 ? ['value_int' => (int) $v, 'value_text' => null, 'value_other' => null] : null;
            case 'yesno':
                return in_array($v, ['yes', 'no'], true) ? ['value_int' => $v === 'yes' ? 1 : 0, 'value_text' => $v, 'value_other' => null] : null;
            case 'choice':
                $choices = $q->choices();
                if (! is_string($v) || ! isset($choices[$v])) {
                    return null;
                }
                $text = $choices[$v]['other'] && is_string($other) ? mb_substr(trim($other), 0, 200) : null;

                return ['value_int' => null, 'value_text' => $v, 'value_other' => $text !== '' ? $text : null];
            case 'text':
                return is_string($v) && trim($v) !== '' && mb_strlen($v) <= 2000 ? ['value_int' => null, 'value_text' => trim($v), 'value_other' => null] : null;
        }

        return null;
    }

    /**
     * Limits per ten minutes: a tight one per visit (one diner's page), and a much higher one per
     * IP, because a whole dining room on the restaurant's Wi-Fi, or many phones behind a mobile
     * carrier's shared address, arrive from one IP. A real complaint must not bounce.
     */
    private function tooMany(Request $request, array $visit, string $what, int $perVisit, int $perIp): bool
    {
        $keys = [
            "survey:{$what}:v:".$visit['sid'] => $perVisit,
            "survey:{$what}:ip:".(Event::hashIp($request->ip()) ?? 'none') => $perIp,
        ];
        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return true;
            }
        }
        foreach ($keys as $key => $max) {
            RateLimiter::hit($key, 600);
        }

        return false;
    }

    private function clean(?string $s): ?string
    {
        $s = trim((string) $s);

        return $s === '' ? null : $s;
    }

    private function invalid(): JsonResponse
    {
        return response()->json(['ok' => false, 'error' => 'invalid'], 422);
    }
}
