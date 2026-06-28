<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class GeminiPlannerService
{
    /**
     * @param array{categories: array<int, array<string, mixed>>, priorities: array<int, array<string, mixed>>, date: string, timezone: string} $context
     * @return array<int, array<string, mixed>>
     */
    public function extractTasks(string $transcript, array $context): array
    {
        $apiKey = trim((string) env('GEMINI_API_KEY', ''));
        if ($apiKey === '') {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        if (! extension_loaded('curl')) {
            throw new RuntimeException('PHP curl extension is required for Gemini integration.');
        }

        $model = trim((string) env('GEMINI_MODEL', 'gemini-2.5-flash-lite'));
        $baseUrl = rtrim((string) env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $endpoint = $baseUrl . '/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);

        $categoryNames = array_values(array_map(static fn (array $item): string => (string) $item['name'], $context['categories']));
        $priorityNames = array_values(array_map(static fn (array $item): string => (string) $item['name'], $context['priorities']));

        $instructions = implode("\n", [
            'You convert natural speech into daily planner tasks for VocaPlan.',
            'Extract clear actionable tasks only. Ignore filler words, repeated phrases, speech-recognition mistakes, and narration that is not an activity.',
            'Split one long voice note into separate tasks when it mentions separate activities, courses, meetings, errands, or family plans.',
            'Keep task titles short and concrete. Preserve important names such as course names, instructor names, platforms, and people.',
            'Use mentioned durations exactly when possible. If no duration is mentioned, choose a reasonable duration between 15 and 60 minutes.',
            'Do not invent extra tasks, dates, times, links, or priorities. Leave due_time empty unless a real time is clearly mentioned.',
            'Use only the provided categories and priorities. If unsure, use Personal and Medium.',
            'Create tasks only for the provided planner_date.',
            'Return JSON only. Do not include markdown.',
        ]);

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $instructions],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        [
                            'text' => json_encode([
                                'planner_date' => $context['date'],
                                'timezone' => $context['timezone'],
                                'allowed_categories' => $categoryNames,
                                'allowed_priorities' => $priorityNames,
                                'speech_transcript' => $transcript,
                            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 1400,
                'responseMimeType' => 'application/json',
                'responseSchema' => $this->schema(),
            ],
        ];

        $response = $this->postJson($endpoint, $payload);
        $text = $this->outputText($response);
        $decoded = json_decode($text, true);

        if (! is_array($decoded) || ! isset($decoded['tasks']) || ! is_array($decoded['tasks'])) {
            throw new RuntimeException('Gemini returned an invalid task response.');
        }

        return $decoded['tasks'];
    }

    /** @return array<string, mixed> */
    private function schema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'tasks' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'title' => ['type' => 'STRING'],
                            'description' => ['type' => 'STRING'],
                            'category' => ['type' => 'STRING'],
                            'priority' => ['type' => 'STRING'],
                            'duration_minutes' => ['type' => 'INTEGER'],
                            'due_time' => ['type' => 'STRING'],
                            'notes' => ['type' => 'STRING'],
                            'link_url' => ['type' => 'STRING'],
                        ],
                        'required' => ['title', 'description', 'category', 'priority', 'duration_minutes', 'due_time', 'notes', 'link_url'],
                    ],
                ],
            ],
            'required' => ['tasks'],
        ];
    }

    /** @return array<string, mixed> */
    private function postJson(string $endpoint, array $payload): array
    {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('Gemini request failed: ' . $error);
        }

        $decoded = json_decode((string) $body, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini returned a non-JSON response.');
        }

        if ($status < 200 || $status >= 300) {
            $message = $decoded['error']['message'] ?? 'Gemini request failed.';
            throw new RuntimeException((string) $message);
        }

        return $decoded;
    }

    private function outputText(array $response): string
    {
        $parts = [];
        foreach (($response['candidates'] ?? []) as $candidate) {
            foreach (($candidate['content']['parts'] ?? []) as $part) {
                if (isset($part['text']) && is_string($part['text'])) {
                    $parts[] = $part['text'];
                }
            }
        }

        $text = trim(implode("\n", $parts));
        if ($text === '') {
            throw new RuntimeException('Gemini response did not include text output.');
        }

        return $text;
    }
}
