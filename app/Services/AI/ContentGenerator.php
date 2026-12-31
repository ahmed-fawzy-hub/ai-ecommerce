<?php

namespace App\Services\AI;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * AI content for the admin panel: product texts, category pages, key features, FAQs and specifications.
 * Every method throws RuntimeException with a message that can be shown to the admin.
 */
class ContentGenerator
{
    public function __construct(
        protected OpenAIClient $client,
        protected AiSettings $settings,
        protected PageTextFetcher $fetcher,
    ) {}

    /**
     * @return array{description: string, short_description: string, meta_title: string, meta_description: string, meta_keywords: string}
     */
    public function productContent(string $name, string $category = ''): array
    {
        $prompt = $this->settings->prompt('product_content', ['name' => $name, 'category' => $category ?: 'general']) . "\nInclude:
- description: A persuasive, detailed, professional product description of about {$this->descriptionWords()} words.
- short_description: A concise 1-2 sentence summary of the product.
- meta_title: An SEO-friendly page title (50-60 characters).
- meta_description: A compelling SEO meta description (140-160 characters).
- meta_keywords: Exactly {$this->keywordCount()} comma-separated relevant SEO keywords.
Return only valid JSON.";

        $data = $this->client->json(
            $this->system('You are an expert e-commerce SEO content writer.', '{"description": "string", "short_description": "string", "meta_title": "string", "meta_description": "string", "meta_keywords": "string"}'),
            $prompt,
        );

        return $this->strings($data, ['description', 'short_description', 'meta_title', 'meta_description', 'meta_keywords']);
    }

    /**
     * @return array{description: string, meta_title: string, meta_description: string, meta_keywords: string}
     */
    public function categoryContent(string $name, string $parent = ''): array
    {
        $prompt = $this->settings->prompt('category_content', ['name' => $name, 'category' => $parent ?: 'none']) . "\nInclude:
- description: Short paragraphs (about {$this->descriptionWords()} words in total) that introduce the category and help shoppers choose.
- meta_title: SEO page title (50-60 characters).
- meta_description: SEO meta description (140-160 characters).
- meta_keywords: Exactly {$this->keywordCount()} comma-separated keywords.";

        $data = $this->client->json(
            $this->system('You are an expert e-commerce SEO copywriter.', '{"description": "string", "meta_title": "string", "meta_description": "string", "meta_keywords": "string"}'),
            $prompt,
        );

        $result = $this->strings($data, ['description', 'meta_title', 'meta_description', 'meta_keywords']);
        $result['meta_title'] = Str::limit($result['meta_title'], 250, '');
        $result['meta_description'] = Str::limit($result['meta_description'], 250, '');
        $result['meta_keywords'] = Str::limit($result['meta_keywords'], 250, '');

        return $result;
    }

    protected function descriptionWords(): int
    {
        return max(30, min(1000, (int) $this->settings->get('description_words')));
    }

    protected function keywordCount(): int
    {
        return max(1, min(30, (int) $this->settings->get('keyword_count')));
    }

    /**
     * @return array<int, string>
     */
    public function keyFeatures(string $name, string $category = '', string $brand = '', string $description = ''): array
    {
        $prompt = $this->settings->prompt('key_features', $this->productVars($name, $category, $brand, $description))
            . "\nReturn 5 to 7 short features (max 12 words each), most important first. Do not invent exact numbers that are not in the description.";

        $data = $this->client->json(
            $this->system('You write clear product highlights for an online store.', '{"features": ["string"]}'),
            $prompt,
        );

        $features = collect($data['features'] ?? [])
            ->filter(fn ($f) => is_string($f) && trim($f) !== '')
            ->map(fn ($f) => Str::limit(trim($f), 200, ''))
            ->take(10)
            ->values()
            ->all();

        if ($features === []) {
            throw new RuntimeException('AI did not return any features.');
        }

        return $features;
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    public function faqs(string $name, string $category = '', string $brand = '', string $description = ''): array
    {
        $prompt = $this->settings->prompt('faqs', $this->productVars($name, $category, $brand, $description))
            . "\nReturn 4 to 6 questions. Answers: 1-3 sentences. If the answer is not known from the description, give general guidance and suggest contacting the store instead of inventing facts.";

        $data = $this->client->json(
            $this->system('You write helpful product FAQs for an online store.', '{"faqs": [{"question": "string", "answer": "string"}]}'),
            $prompt,
        );

        $faqs = collect($data['faqs'] ?? [])
            ->filter(fn ($f) => is_array($f) && filled($f['question'] ?? null) && filled($f['answer'] ?? null))
            ->map(fn ($f) => ['question' => trim((string) $f['question']), 'answer' => trim((string) $f['answer'])])
            ->take(10)
            ->values()
            ->all();

        if ($faqs === []) {
            throw new RuntimeException('AI did not return any FAQs.');
        }

        return $faqs;
    }

    /**
     * Read the product page on the brand's website and pull out its specifications.
     *
     * @return array<string, string> name => value
     */
    public function specifications(string $url, string $name, string $brand = ''): array
    {
        $pageText = $this->fetcher->fetch($url);

        $prompt = $this->settings->prompt('specifications', ['name' => $name, 'brand' => $brand ?: 'unknown', 'page_text' => $pageText])
            . "\nUse only facts written in the text. Use short names (e.g. \"Display\", \"Battery\", \"Weight\") and include units in the values. Return at most 20 rows. If the text has no specifications, return an empty list.";

        $data = $this->client->json(
            $this->system('You extract product specifications from web pages accurately.', '{"specifications": [{"name": "string", "value": "string"}]}', false),
            $prompt,
            ['temperature' => 0.1, 'max_tokens' => 1200],
        );

        $specs = collect($data['specifications'] ?? [])
            ->filter(fn ($row) => is_array($row) && filled($row['name'] ?? null) && filled($row['value'] ?? null))
            ->mapWithKeys(fn ($row) => [Str::limit(trim((string) $row['name']), 80, '') => Str::limit(trim((string) $row['value']), 300, '')])
            ->take(30)
            ->all();

        if ($specs === []) {
            throw new RuntimeException('No specifications were found on that page.');
        }

        return $specs;
    }

    protected function system(string $role, string $schema, bool $withStyle = true): string
    {
        return $role
            . ($withStyle ? "\n" . $this->settings->styleGuide() : '')
            . "\nReturn only valid JSON without markdown formatting, using this exact schema: {$schema}.";
    }

    protected function productVars(string $name, string $category, string $brand, string $description): array
    {
        return [
            'name' => $name,
            'category' => $category ?: 'general',
            'brand' => $brand ?: 'unknown',
            'description' => Str::limit(trim(strip_tags($description)), 3000) ?: 'not provided',
        ];
    }

    protected function strings(array $data, array $keys): array
    {
        return collect($keys)->mapWithKeys(fn ($key) => [$key => trim((string) ($data[$key] ?? ''))])->all();
    }
}
