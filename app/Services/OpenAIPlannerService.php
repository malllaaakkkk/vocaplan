<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class OpenAIPlannerService
{
    /**
     * @param array{categories: array<int, array<string, mixed>>, priorities: array<int, array<string, mixed>>, date: string, timezone: string} $context
     * @return array<int, array<string, mixed>>
     */
    public function extractTasks(string $transcript, array $context): array
    {
        $apiKey = trim((string) env('OPENAI_API_KEY', ''));
        if ($apiKey === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        if (! extension_loaded('curl')) {
            throw new RuntimeException('PHP curl extension is required for OpenAI integration.');
        }

        $endpoint = rtrim((string) env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/') . '/responses';
        $model = (string) env('OPENAI_MODEL', 'gpt-4.1-mini');
        $categoryNames = array_values(array_map(static fn (array $item): string => (string) $item['name'], $context['categories']));
        $priorityNames = array_values(array_map(static fn (array $item): string => (string) $item['name'], $context['priorities']));

        $payload = [
            'model' => $model,
            'instructions' => implode("\n", [
                'You convert natural speech into daily planner tasks for SpeakPlan.',
                'Extract clear actionable tasks only. Ignore filler words, repeated phrases, speech-recognition mistakes, and narration that is not an activity.',
                'Split one long voice note into separate tasks when it mentions separate activities, courses, meetings, errands, or family plans.',
                'Keep task titles short and concrete. Preserve important names such as course names, instructor names, platforms, and people.',
                'Use mentioned durations exactly when possible. If no duration is mentioned, choose a reasonable duration between 15 and 60 minutes.',
                'Do not invent extra tasks, dates, times, links, or priorities. Leave due_time empty unless a real time is clearly mentioned.',
                'Use only the provided categories and priorities. If unsure, use Personal and Medium.',
                'Create tasks only for the provided planner_date.',
                'Return valid JSON that matches the schema exactly. Do not include markdown.',
            ]),
            'input' => [
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'input_text',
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
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => 'speakplan_tasks',
                    'strict' => true,
                    'schema' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'properties' => [
                            'tasks' => [
                                'type' => 'array',
                                'maxItems' => 10,
                                'items' => [
                                    'type' => 'object',
                                    'additionalProperties' => false,
                                    'properties' => [
                                        'title' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 160],
                                        'description' => ['type' => 'string', 'maxLength' => 500],
                                        'category' => ['type' => 'string'],
                                        'priority' => ['type' => 'string'],
                                        'duration_minutes' => ['type' => 'integer', 'minimum' => 5, 'maximum' => 720],
                                        'due_time' => ['type' => 'string', 'description' => 'HH:MM 24-hour time, or empty string if not mentioned'],
                                        'notes' => ['type' => 'string', 'maxLength' => 500],
                                        'link_url' => ['type' => 'string', 'description' => 'URL if explicitly mentioned, otherwise empty string'],
                                    ],
                                    'required' => ['title', 'description', 'category', 'priority', 'duration_minutes', 'due_time', 'notes', 'link_url'],
                                ],
                            ],
                        ],
                        'required' => ['tasks'],
                    ],
                ],
            ],
            'max_output_tokens' => 1400,
        ];

        $response = $this->postJson($endpoint, $apiKey, $payload);
        $text = $this->outputText($response);
        $decoded = json_decode($text, true);

        if (! is_array($decoded) || ! isset($decoded['tasks']) || ! is_array($decoded['tasks'])) {
            throw new RuntimeException('OpenAI returned an invalid task response.');
        }

        return $decoded['tasks'];
    }

    /** @return array<string, mixed> */
    private function postJson(string $endpoint, string $apiKey, array $payload): array
    {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('OpenAI request failed: ' . $error);
        }

        $decoded = json_decode((string) $body, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('OpenAI returned a non-JSON response.');
        }

        if ($status < 200 || $status >= 300) {
            $message = $decoded['error']['message'] ?? 'OpenAI request failed.';
            throw new RuntimeException((string) $message);
        }

        return $decoded;
    }

    private function outputText(array $response): string
    {
        if (isset($response['output_text']) && is_string($response['output_text'])) {
            return $response['output_text'];
        }

        $parts = [];
        foreach (($response['output'] ?? []) as $item) {
            foreach (($item['content'] ?? []) as $content) {
                if (isset($content['text']) && is_string($content['text'])) {
                    $parts[] = $content['text'];
                }
            }
        }

        $text = trim(implode("\n", $parts));
        if ($text === '') {
            throw new RuntimeException('OpenAI response did not include text output.');
        }

        return $text;
    }
}
