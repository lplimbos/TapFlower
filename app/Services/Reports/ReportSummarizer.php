<?php

namespace App\Services\Reports;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use RuntimeException;

/**
 * Writes the short Spanish summary at the top of a weekly report, using Claude.
 *
 * Claude only sees the report's numbers: no IPs, no visitor hashes, no diner contact data and
 * no diner-written text (free-text survey answers and "Otro: ..." answers become counts).
 * Manager-message texts are left out unless tapflower.report.summary_includes_messages is on.
 * Without an API key, enabled() is false and the report goes out with the numbers only.
 */
class ReportSummarizer
{
    private const SYSTEM = <<<'TXT'
Eres el analista de TapFlower, un sistema de tarjetas NFC/QR para restaurantes en México. Cada semana escribes un resumen breve para el dueño o gerente del restaurante, a partir de los números de su reporte semanal (en JSON).

Qué medimos: los clientes tocan la tarjeta del mesero con el teléfono (chip NFC, "tap") o escanean su QR ("scan"), o abren el enlace del restaurante directamente ("link"). Ven el menú, enlaces para dejar reseñas en Google/TripAdvisor, redes sociales y a veces una encuesta corta y anónima (calificaciones de 1 a 5 o una pregunta de sí/no; a cada cliente le toca una sola pregunta, por eso cada pregunta tiene pocas respuestas). También pueden dejar un mensaje para el gerente. "previous" son los números de la semana anterior.

Escribe en español de México, claro y directo, como un consultor de confianza que le habla al dueño (de usted). Formato: texto plano, sin títulos ni negritas ni tablas.
1. Un párrafo de 2 o 3 frases con lo más importante de la semana.
2. "Puntos a atender:" seguido de 1 a 3 viñetas que empiecen con "- ", ordenadas por importancia: los problemas que se repiten, con el dato que lo respalda.
3. "Sugerencias:" seguido de 1 o 2 viñetas con acciones concretas y realistas para la próxima semana.

Reglas:
- Usa solo los números del JSON; no inventes datos ni causas. Si algo es una hipótesis, dilo como tal.
- Con menos de 3 respuestas para una pregunta o un mesero, dilo ("con pocas respuestas") y no saques conclusiones fuertes.
- No pidas ni sugieras ocultar las reseñas a clientes insatisfechos ni pedir reseñas solo a clientes contentos.
- "review_flags" y "review_rate" de cada mesero señalan clics a reseñas que podrían ser del propio mesero (el mismo teléfono que repite en sus tarjetas, clics inmediatos sin hacer nada más, o muchos más clics por visita que el resto del equipo). Si aparecen en los puntos a atender, menciónalo como algo a revisar, nunca como una acusación.
- Nombra a los meseros solo para reconocer un buen resultado o cuando un dato claro lo justifique; con respeto.
- Si la semana tuvo muy poca actividad, dilo en una frase y sugiere cómo aumentar el uso de las tarjetas.
- Máximo 180 palabras.
TXT;

    public function enabled(): bool
    {
        return is_string(config('tapflower.report.anthropic_key')) && config('tapflower.report.anthropic_key') !== '';
    }

    public function model(): string
    {
        return (string) config('tapflower.report.model');
    }

    /** The report data as Claude sees it: numbers only, no personal data. */
    public function input(array $data): array
    {
        $includeMessages = (bool) config('tapflower.report.summary_includes_messages');
        $data['messages'] = $includeMessages
            ? array_map(fn ($m) => ['at' => $m['at'], 'waiter' => $m['waiter'], 'branch' => $m['branch'], 'message' => $m['message']], $data['messages'])
            : ['count' => count($data['messages'])];
        unset($data['generated_at'], $data['restaurant']['id']);
        foreach ($data['survey']['questions'] ?? [] as $i => $row) {
            foreach (['other_texts', 'texts'] as $key) {
                if (array_key_exists($key, $row)) {
                    $data['survey']['questions'][$i][$key] = ['count' => count((array) $row[$key])];
                }
            }
        }

        return $data;
    }

    /**
     * @throws RuntimeException when the API call fails or Claude declines
     */
    public function summarize(array $data): string
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Falta ANTHROPIC_API_KEY.');
        }

        $client = new Client(apiKey: (string) config('tapflower.report.anthropic_key'));
        $json = json_encode($this->input($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        try {
            $message = $client->beta->messages->create(
                maxTokens: 4000,
                model: $this->model(),
                system: self::SYSTEM,
                messages: [[
                    'role' => 'user',
                    'content' => "Reporte semanal de {$data['restaurant']['name']} ({$data['period']['label']}):\n\n{$json}",
                ]],
                outputConfig: ['effort' => 'medium'],
                // If the model declines for policy reasons, the API retries on its default fallback model.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (APIException $e) {
            throw new RuntimeException('Error de la API de Claude: '.$e->getMessage(), 0, $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('Claude no generó el resumen (refusal).');
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }
        $text = trim($text);
        if ($text === '') {
            throw new RuntimeException('Claude devolvió un resumen vacío (stop: '.$message->stopReason.').');
        }

        return $text;
    }
}
