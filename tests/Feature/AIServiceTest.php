<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\Category;
use App\Models\User;
use App\Services\Frontend\AIService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AIServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_all_product_content_in_a_single_openai_request(): void
    {
        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-4.1-mini',
        ]);

        $payload = [
            'description' => 'The iPhone 16 Pro Max delivers pro-level performance with an A18 Pro chip and titanium design.',
            'short_description' => 'Flagship smartphone with A18 Pro chip and Pro camera system.',
            'meta_title' => 'iPhone 16 Pro Max | Flagship Smartphone',
            'meta_description' => 'Buy the iPhone 16 Pro Max in Mobiles with pro camera system, A18 Pro chip, and all-day battery life.',
            'meta_keywords' => 'iPhone 16 Pro Max, Apple smartphone, Mobiles, 5G phone',
        ];

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode($payload),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(AIService::class)->generateProductContent('iPhone 16 Pro Max', 'Mobiles');

        $this->assertSame($payload, $result);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === 'https://api.openai.com/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-openai-key')
                && ($body['model'] ?? null) === 'gpt-4.1-mini'
                && ($body['temperature'] ?? null) === 0.7
                && ($body['response_format']['type'] ?? null) === 'json_object'
                && str_contains($body['messages'][1]['content'] ?? '', 'iPhone 16 Pro Max')
                && str_contains($body['messages'][1]['content'] ?? '', 'Mobiles');
        });
    }

    public function test_it_parses_json_wrapped_in_markdown_fences(): void
    {
        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-4.1-mini',
        ]);

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => "```json\n{\"description\":\"Full desc\",\"short_description\":\"Short desc\",\"meta_title\":\"Meta Title\",\"meta_description\":\"Meta Desc\",\"meta_keywords\":\"kw1, kw2\"}\n```",
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(AIService::class)->generateProductContent('iPhone 16 Pro Max', 'Mobiles');

        $this->assertSame([
            'description' => 'Full desc',
            'short_description' => 'Short desc',
            'meta_title' => 'Meta Title',
            'meta_description' => 'Meta Desc',
            'meta_keywords' => 'kw1, kw2',
        ], $result);
    }

    public function test_it_returns_error_when_api_key_is_missing(): void
    {
        config(['services.openai.key' => null]);

        Http::fake();

        $result = app(AIService::class)->generateProductContent('Test Product', 'Mobiles');

        $this->assertSame(['error' => 'OpenAI API key is not configured.'], $result);
        Http::assertNothingSent();
    }

    public function test_it_handles_openai_api_failure_gracefully(): void
    {
        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-4.1-mini',
        ]);

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'error' => ['message' => 'Rate limit exceeded'],
            ], 429),
        ]);

        $result = app(AIService::class)->generateProductContent('Test Product', 'Mobiles');

        $this->assertArrayHasKey('error', $result);
    }

    public function test_filament_product_form_populates_all_ai_fields(): void
    {
        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-4.1-mini',
        ]);

        $user = User::factory()->admin()->create();
        $category = Category::create([
            'name' => 'Mobiles',
            'slug' => 'mobiles',
            'status' => true,
        ]);

        $payload = [
            'description' => 'Professional product description for iPhone 16 Pro Max.',
            'short_description' => 'Short summary of iPhone 16 Pro Max.',
            'meta_title' => 'iPhone 16 Pro Max - Mobiles',
            'meta_description' => 'Discover the iPhone 16 Pro Max in our Mobiles store.',
            'meta_keywords' => 'iphone 16 pro max, mobiles, smartphone',
        ];

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode($payload),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($user);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'iPhone 16 Pro Max',
                'category_id' => $category->id,
            ])
            ->callAction(
                TestAction::make('generate_ai_content')->schemaComponent('description_section', schema: 'form')
            )
            ->assertSchemaStateSet($payload)
            ->assertNotified('AI Content Generated');
    }

    public function test_filament_product_form_warns_when_product_name_is_empty(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        Http::fake();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => '',
            ])
            ->callAction(
                TestAction::make('generate_ai_content')->schemaComponent('description_section', schema: 'form')
            )
            ->assertNotified('Product name is required');

        Http::assertNothingSent();
    }
}
