<?php

namespace App\Services\AI;

use App\Models\AiSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * AI settings: values saved in the admin panel, falling back to config/ai.php.
 * Keys use dot notation, e.g. "model" or "prompts.faqs".
 */
class AiSettings
{
    public const CACHE_KEY = 'ai_settings';

    public const BOOLEAN_KEYS = ['enabled', 'search_enabled', 'chatbot_enabled'];

    public const NUMERIC_KEYS = ['temperature', 'max_tokens'];

    /** @var array<string, mixed>|null */
    protected ?array $saved = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $saved = $this->saved();

        if (array_key_exists($key, $saved) && $saved[$key] !== null && $saved[$key] !== '') {
            return $this->cast($key, $saved[$key]);
        }

        if ($key === 'model') {
            return config('ai.model') ?: config('services.openai.model', 'gpt-4.1-mini');
        }

        return config('ai.' . $key, $default);
    }

    public function enabled(string $feature = 'enabled'): bool
    {
        if (! filled(config('services.openai.key')) || ! $this->get('enabled')) {
            return false;
        }

        return $feature === 'enabled' ? true : (bool) $this->get($feature);
    }

    public function prompt(string $name, array $replace = []): string
    {
        $template = (string) $this->get('prompts.' . $name, '');

        return strtr($template, collect($replace)->mapWithKeys(fn ($value, $key) => ['{' . $key . '}' => (string) $value])->all());
    }

    /**
     * Instructions added to every content prompt (tone, language, audience, extra rules).
     */
    public function styleGuide(): string
    {
        $lines = [
            'Write in ' . $this->get('language') . '.',
            'Tone: ' . $this->get('tone') . '.',
            'Audience: ' . $this->get('audience') . '.',
        ];

        if (filled($extra = $this->get('extra_instructions'))) {
            $lines[] = 'Extra instructions from the store owner: ' . $extra;
        }

        return implode("\n", $lines);
    }

    /** Everything, flattened with dot keys, for the settings form. */
    public function all(): array
    {
        $defaults = Arr::dot(config('ai'));

        return collect($defaults)->mapWithKeys(fn ($value, $key) => [$key => $this->get($key)])->all();
    }

    public function save(array $values): void
    {
        foreach (Arr::dot($values) as $key => $value) {
            if (! array_key_exists($key, Arr::dot(config('ai')))) {
                continue;
            }

            AiSetting::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? (int) $value : $value]);
        }

        Cache::forget(self::CACHE_KEY);
        $this->saved = null;
    }

    protected function saved(): array
    {
        if ($this->saved !== null) {
            return $this->saved;
        }

        try {
            return $this->saved = Cache::rememberForever(self::CACHE_KEY, fn () => Schema::hasTable('ai_settings')
                ? AiSetting::pluck('value', 'key')->all()
                : []);
        } catch (Throwable) {
            return $this->saved = [];
        }
    }

    protected function cast(string $key, mixed $value): mixed
    {
        return match (true) {
            in_array($key, self::BOOLEAN_KEYS, true) => (bool) (int) $value,
            $key === 'max_tokens' => (int) $value,
            $key === 'temperature' => (float) $value,
            default => $value,
        };
    }
}
