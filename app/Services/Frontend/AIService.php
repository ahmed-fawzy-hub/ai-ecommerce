<?php
namespace App\Services\Frontend;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIService
{
    public function generateProductDescription(string $productName, string $categoryName = ''): string
    {
        $apiKey = config('services.openai.key');

        if (empty($apiKey)) {
            return 'OpenAI API key is not configured.';
        }

        try {
            $response = Http::timeout(60)
                ->when(app()->isLocal(), fn ($request) => $request->withoutVerifying())
                ->withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => config('services.openai.model', 'gpt-4.1-mini'),
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are an expert e-commerce content writer.',
                        ],
                        [
                            'role' => 'user',
                            'content' => "Write a compelling, SEO-optimized product description for a {$categoryName} product named '{$productName}'. The tone should be persuasive yet professional. Use keywords naturally.",
                        ],
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 250,
                ]);

            if ($response->failed()) {
                Log::error('OpenAI API Error', $response->json() ?? ['status' => $response->status(), 'body' => $response->body()]);

                return 'Unable to generate description. Please check API key and service status.';
            }

            $content = $response->json('choices.0.message.content');

            return is_string($content) && trim($content) !== ''
                ? trim($content)
                : 'AI could not generate description.';
        } catch (Exception $e) {
            Log::error('OpenAI Exception: ' . $e->getMessage());

            return 'Error: ' . $e->getMessage();
        }
    }

    /**
     * Generate product descriptions and SEO metadata in a single OpenAI API request.
     * Uses the prompt, model and style from the admin AI Settings page.
     *
     * @return array{description?: string, short_description?: string, meta_title?: string, meta_description?: string, meta_keywords?: string, error?: string}
     */
    public function generateProductContent(string $productName, string $categoryName = ''): array
    {
        try {
            return app(\App\Services\AI\ContentGenerator::class)->productContent($productName, $categoryName);
        } catch (\RuntimeException $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
