<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * One place that talks to OpenAI, using the model and limits from the AI settings.
 */
class OpenAIClient
{
    public const URL = 'https://api.openai.com/v1/chat/completions';

    public function __construct(
        protected AiSettings $settings,
    ) {}

    /**
     * Send a system + user prompt and return the decoded JSON answer.
     *
     * @param  array{temperature?: float, max_tokens?: int}  $options
     *
     * @throws RuntimeException with a message that is safe to show to an admin
     */
    public function json(string $system, string $user, array $options = []): array
    {
        return $this->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], $options);
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     *
     * @throws RuntimeException
     */
    public function chat(array $messages, array $options = []): array
    {
        $apiKey = config('services.openai.key');

        if (blank($apiKey)) {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        try {
            $response = Http::timeout(60)
                ->when(app()->isLocal(), fn ($request) => $request->withoutVerifying())
                ->withToken($apiKey)
                ->post(self::URL, [
                    'model' => $this->settings->get('model'),
                    'response_format' => ['type' => 'json_object'],
                    'messages' => $messages,
                    'temperature' => (float) ($options['temperature'] ?? $this->settings->get('temperature')),
                    'max_tokens' => (int) ($options['max_tokens'] ?? $this->settings->get('max_tokens')),
                ]);
        } catch (\Throwable $e) {
            Log::error('OpenAI connection error: ' . $e->getMessage());

            throw new RuntimeException('Could not reach OpenAI. Please try again.');
        }

        if ($response->failed()) {
            Log::error('OpenAI API Error', $response->json() ?? ['status' => $response->status()]);

            throw new RuntimeException(match ($response->json('error.code')) {
                'credit_balance_exhausted', 'insufficient_quota' => 'Your OpenAI account has no credit left. Add credit at platform.openai.com.',
                'invalid_api_key' => 'The OpenAI API key is not valid.',
                default => 'OpenAI returned an error (HTTP ' . $response->status() . '). Please try again.',
            });
        }

        $content = (string) $response->json('choices.0.message.content');
        $decoded = json_decode((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($content)), true);

        if (! is_array($decoded)) {
            Log::error('OpenAI Invalid JSON Response', ['content' => $content]);

            throw new RuntimeException('AI returned an invalid JSON response.');
        }

        return $decoded;
    }
}
