<?php

namespace Tests\Feature;

use App\Filament\Pages\AiSettings as AiSettingsPage;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\AI\AiSettings;
use App\Services\AI\PageTextFetcher;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AiFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Category $phones;

    protected Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => 'test-key', 'services.openai.model' => 'gpt-4.1-mini']);
        $this->admin = User::factory()->admin()->create();
        $this->phones = Category::create(['name' => 'Mobiles', 'slug' => 'mobiles', 'status' => true]);
        $this->brand = Brand::create(['name' => 'Nova', 'slug' => 'nova', 'status' => true]);
    }

    protected function fakeAi(array $answer): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode($answer)]]]])]);
    }

    protected function product(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->phones->id, 'brand_id' => $this->brand->id, 'name' => 'Nova X1', 'product_family' => 'nova-x1', 'color' => 'Black', 'slug' => 'nova-x1-' . uniqid(),
            'price' => 300, 'sku' => 'NX-' . uniqid(), 'stock' => 5, 'status' => true,
        ], $overrides));
    }

    // ---- #43-44 AI settings -------------------------------------------------

    public function test_admin_can_save_ai_settings_and_they_are_used_in_requests(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(AiSettingsPage::class)
            ->assertSchemaStateSet(['model' => 'gpt-4.1-mini', 'temperature' => 0.7, 'language' => 'English'])
            ->fillForm([
                'model' => 'gpt-4.1',
                'temperature' => 0.3,
                'max_tokens' => 600,
                'language' => 'Arabic',
                'tone' => 'friendly',
                'extra_instructions' => 'Never mention competitors.',
                'prompts.key_features' => 'Custom features prompt for {name} by {brand}.',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('AI settings saved');

        $settings = app(AiSettings::class);
        $this->assertSame('gpt-4.1', $settings->get('model'));
        $this->assertSame(0.3, $settings->get('temperature'));
        $this->assertSame(600, $settings->get('max_tokens'));

        $this->fakeAi(['features' => ['Long battery life', 'Bright screen']]);

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Nova X1', 'category_id' => $this->phones->id, 'brand_id' => $this->brand->id])
            ->callAction(TestAction::make('generate_key_features')->schemaComponent('key_features_section', schema: 'form'));

        Http::assertSent(function (Request $request) {
            return $request['model'] === 'gpt-4.1'
                && $request['temperature'] === 0.3
                && $request['max_tokens'] === 600
                && str_contains($request['messages'][0]['content'], 'Write in Arabic.')
                && str_contains($request['messages'][0]['content'], 'Tone: friendly.')
                && str_contains($request['messages'][0]['content'], 'Never mention competitors.')
                && str_contains($request['messages'][1]['content'], 'Custom features prompt for Nova X1 by Nova.');
        });
    }

    public function test_description_length_and_keyword_count_are_used_in_prompts(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(AiSettingsPage::class)
            ->assertSchemaStateSet(['description_words' => 150, 'keyword_count' => 8])
            ->fillForm(['description_words' => 80, 'keyword_count' => 5])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(AiSettingsPage::class)
            ->fillForm(['description_words' => 5, 'keyword_count' => 99])
            ->call('save')
            ->assertHasFormErrors(['description_words', 'keyword_count']);

        $this->fakeAi(['description' => 'D', 'short_description' => 'S', 'meta_title' => 'T', 'meta_description' => 'M', 'meta_keywords' => 'a,b']);
        app(\App\Services\AI\ContentGenerator::class)->productContent('Nova X1', 'Phones');
        app(\App\Services\AI\ContentGenerator::class)->categoryContent('Phones');

        Http::assertSent(fn (Request $r) => str_contains($r['messages'][1]['content'], 'product description of about 80 words')
            && str_contains($r['messages'][1]['content'], 'Exactly 5 comma-separated relevant SEO keywords'));
        Http::assertSent(fn (Request $r) => str_contains($r['messages'][1]['content'], 'about 80 words in total')
            && str_contains($r['messages'][1]['content'], 'Exactly 5 comma-separated keywords'));
    }

    public function test_specifications_prompt_must_keep_page_text_placeholder(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(AiSettingsPage::class)
            ->fillForm(['prompts.specifications' => 'Extract specs please.'])
            ->call('save')
            ->assertNotified('The specifications prompt must contain {page_text}');

        $this->assertStringContainsString('{page_text}', app(AiSettings::class)->get('prompts.specifications'));
    }

    public function test_settings_page_is_for_admins_only(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/ai-settings')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/ai-settings')->assertOk()->assertSee('AI Settings');
    }

    public function test_connection_test_reports_no_credit_clearly(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['code' => 'credit_balance_exhausted']], 429)]);
        $this->actingAs($this->admin);

        Livewire::test(AiSettingsPage::class)
            ->callAction('testConnection')
            ->assertNotified('OpenAI connection failed');
    }

    // ---- #45 category content ------------------------------------------------

    public function test_category_form_generates_description_and_seo(): void
    {
        $payload = [
            'description' => 'Find the best smartphones for every budget.',
            'meta_title' => 'Smartphones | Best Prices',
            'meta_description' => 'Shop the latest smartphones from top brands.',
            'meta_keywords' => 'smartphones, mobiles, phones',
        ];
        $this->fakeAi($payload);
        $this->actingAs($this->admin);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Smartphones', 'parent_id' => $this->phones->id])
            ->callAction(TestAction::make('generate_category_content')->schemaComponent('category_content_section', schema: 'form'))
            ->assertSchemaStateSet($payload)
            ->assertNotified('Category content generated');

        Http::assertSent(fn (Request $r) => str_contains($r['messages'][1]['content'], "'Smartphones'")
            && str_contains($r['messages'][1]['content'], 'Parent category: Mobiles'));
    }

    public function test_category_action_needs_a_name(): void
    {
        Http::fake();
        $this->actingAs($this->admin);

        Livewire::test(CreateCategory::class)
            ->callAction(TestAction::make('generate_category_content')->schemaComponent('category_content_section', schema: 'form'))
            ->assertNotified('Category name is required');

        Http::assertNothingSent();
    }

    // ---- #48-50 key features, FAQs, specifications ---------------------------

    public function test_product_form_generates_key_features_and_faqs(): void
    {
        $this->actingAs($this->admin);

        $faqs = [['question' => 'Is it waterproof?', 'answer' => 'It is splash resistant.'], ['question' => 'Warranty?', 'answer' => 'One year.']];
        $reply = fn (array $answer) => ['choices' => [['message' => ['content' => json_encode($answer)]]]];
        Http::fakeSequence('api.openai.com/*')
            ->push($reply(['features' => ['6.5" OLED display', '', '5000 mAh battery']]))
            ->push($reply(['faqs' => $faqs]));

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Nova X1', 'description' => 'A phone with a big OLED screen.'])
            ->callAction(TestAction::make('generate_key_features')->schemaComponent('key_features_section', schema: 'form'))
            ->assertSchemaStateSet(['key_features' => fn ($items) => collect($items)->pluck('feature')->all() === ['6.5" OLED display', '5000 mAh battery']])
            ->assertNotified('Key features generated');

        Http::assertSent(fn (Request $r) => str_contains($r['messages'][1]['content'], 'A phone with a big OLED screen.'));

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Nova X1'])
            ->callAction(TestAction::make('generate_faqs')->schemaComponent('faqs_section', schema: 'form'))
            ->assertSchemaStateSet(['faqs' => fn ($state) => array_values($state) === $faqs])
            ->assertNotified('FAQs generated');
    }

    public function test_specifications_are_read_from_the_brand_page(): void
    {
        Http::fake([
            '93.184.215.14/*' => Http::response('<html><head><script>var x=1;</script></head><body><nav>Menu</nav><h1>Nova X1</h1><table><tr><td>Display</td><td>6.5 inch OLED</td></tr><tr><td>Battery</td><td>5000 mAh</td></tr></table><p>Lots of marketing text about the phone and its amazing features for everyone.</p></body></html>'),
            'api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode(['specifications' => [
                ['name' => 'Display', 'value' => '6.5 inch OLED'], ['name' => 'Battery', 'value' => '5000 mAh'], ['name' => '', 'value' => 'x'],
            ]])]]]]),
        ]);
        $this->actingAs($this->admin);

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Nova X1', 'brand_id' => $this->brand->id, 'specs_source_url' => 'https://93.184.215.14/nova-x1'])
            ->callAction(TestAction::make('generate_specifications')->schemaComponent('specifications_section', schema: 'form'))
            ->assertSchemaStateSet(['specifications' => fn ($rows) => collect($rows)->mapWithKeys(fn ($row) => [$row['key'] => $row['value']])->all() === ['Display' => '6.5 inch OLED', 'Battery' => '5000 mAh']])
            ->assertNotified('Specifications imported');

        Http::assertSent(function (Request $r) {
            if (! str_contains($r->url(), 'openai')) {
                return false;
            }
            $prompt = $r['messages'][1]['content'];

            return str_contains($prompt, '6.5 inch OLED') && ! str_contains($prompt, 'var x=1') && $r['temperature'] === 0.1;
        });
    }

    public function test_features_faqs_and_specifications_are_saved_with_the_product(): void
    {
        $product = $this->product();
        $this->actingAs($this->admin);

        $reply = fn (array $answer) => ['choices' => [['message' => ['content' => json_encode($answer)]]]];
        Http::fake([
            '93.184.215.14/*' => Http::response('<html><body><table><tr><td>Display</td><td>6.5 inch OLED</td></tr></table><p>More text about the phone so the page is long enough to read.</p></body></html>'),
            'api.openai.com/*' => Http::sequence()
                ->push($reply(['features' => ['Long battery life', 'Fast charging']]))
                ->push($reply(['faqs' => [['question' => 'Warranty?', 'answer' => 'One year.']]]))
                ->push($reply(['specifications' => [['name' => 'Display', 'value' => '6.5 inch OLED']]])),
        ]);

        Livewire::test(\App\Filament\Resources\Products\Pages\EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['specs_source_url' => 'https://93.184.215.14/x1'])
            ->callAction(TestAction::make('generate_key_features')->schemaComponent('key_features_section', schema: 'form'))
            ->callAction(TestAction::make('generate_faqs')->schemaComponent('faqs_section', schema: 'form'))
            ->callAction(TestAction::make('generate_specifications')->schemaComponent('specifications_section', schema: 'form'))
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame(['Long battery life', 'Fast charging'], $product->key_features);
        $this->assertSame([['question' => 'Warranty?', 'answer' => 'One year.']], array_values($product->faqs));
        $this->assertSame(['Display' => '6.5 inch OLED'], $product->specifications);
        $this->assertSame('https://93.184.215.14/x1', $product->specs_source_url);
    }

    public function test_specifications_need_a_link(): void
    {
        Http::fake();
        $this->actingAs($this->admin);

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Nova X1'])
            ->callAction(TestAction::make('generate_specifications')->schemaComponent('specifications_section', schema: 'form'))
            ->assertNotified('AI Generation Failed');

        Http::assertNothingSent();
    }

    public function test_page_fetcher_refuses_private_and_non_http_addresses(): void
    {
        $fetcher = app(PageTextFetcher::class);

        foreach (['http://127.0.0.1/admin', 'http://192.168.1.10/', 'http://10.0.0.5/', 'http://169.254.169.254/latest/meta-data', 'file:///etc/passwd', 'ftp://93.184.215.14/', 'http://user:pass@93.184.215.14/'] as $url) {
            try {
                $fetcher->assertPublicUrl($url);
                $this->fail("Accepted {$url}");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }

        $fetcher->assertPublicUrl('https://93.184.215.14/page');
        $this->addToAssertionCount(1);
    }

    public function test_product_page_shows_features_faqs_and_specifications(): void
    {
        $product = $this->product([
            'key_features' => ['Long battery life', 'Fast charging'],
            'faqs' => [['question' => 'Is it waterproof?', 'answer' => 'It is splash resistant.']],
            'specifications' => ['Display' => '6.5 inch OLED', 'Weight' => '<b>180 g</b>'],
        ]);

        $this->get(route('product.detail', $product->slug))
            ->assertOk()
            ->assertSee('Long battery life')
            ->assertSee('Fast charging')
            ->assertSee('Frequently Asked Questions')
            ->assertSee('Is it waterproof?')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('6.5 inch OLED')
            ->assertSee('&lt;b&gt;180 g&lt;/b&gt;', false)
            ->assertDontSee('<b>180 g</b>', false);
    }

    // ---- #46-47 natural language search --------------------------------------

    public function test_natural_language_search_applies_ai_filters(): void
    {
        $cheap = $this->product(['name' => 'Nova Lite Phone', 'color' => 'Black', 'price' => 150]);
        $this->product(['name' => 'Nova Pro Phone', 'color' => 'Black', 'price' => 900]);
        $this->product(['name' => 'Nova Lite Phone White', 'color' => 'White', 'price' => 140]);

        $this->fakeAi(['keywords' => ['phone'], 'category_id' => $this->phones->id, 'brand_ids' => [$this->brand->id, 999], 'color' => 'black',
            'min_price' => null, 'max_price' => 200, 'sort' => 'price_asc', 'summary' => 'black phones under $200']);

        $this->get(route('shop', ['q' => 'cheap black phone under 200 dollars']))
            ->assertOk()
            ->assertSee('id="ai-search-banner"', false)
            ->assertSee('black phones under $200')
            ->assertSee('Up to $200.00')
            ->assertSee('Nova Lite Phone')
            ->assertDontSee('Nova Pro Phone')
            ->assertDontSee('Nova Lite Phone White');

        Http::assertSent(fn (Request $r) => str_contains($r['messages'][0]['content'], $this->phones->id . ': Mobiles')
            && str_contains($r['messages'][0]['content'], 'COLORS: ')
            && $r['messages'][1]['content'] === 'Shopper search: cheap black phone under 200 dollars');

        // Same query again: answered from cache, OpenAI is not called a second time.
        $this->get(route('shop', ['q' => 'cheap black phone under 200 dollars']))->assertOk()->assertSee($cheap->name);
        Http::assertSentCount(1);
    }

    public function test_exact_and_single_word_searches_skip_ai(): void
    {
        Http::fake();
        $this->product(['name' => 'Nova Lite Phone']);

        $this->get(route('shop', ['q' => 'phone']))->assertOk()->assertSee('Nova Lite Phone')->assertDontSee('id="ai-search-banner"', false);
        $this->get(route('shop', ['q' => 'nova lite', 'exact' => 1]))->assertOk()->assertSee('Nova Lite Phone')->assertDontSee('id="ai-search-banner"', false);

        Http::assertNothingSent();
    }

    public function test_search_falls_back_to_plain_search_when_ai_fails_finds_nothing_or_is_off(): void
    {
        $this->product(['name' => 'Nova Lite Phone']);

        Http::fakeSequence('api.openai.com/*')
            ->push(['error' => ['code' => 'server_error']], 500)
            ->push(['choices' => [['message' => ['content' => json_encode(['keywords' => ['tablet'], 'category_id' => null, 'brand_ids' => [], 'color' => 'Purple', 'min_price' => null, 'max_price' => null, 'sort' => null, 'summary' => 'purple tablets'])]]]]);

        // 1) OpenAI error: plain search.
        $this->get(route('shop', ['q' => 'nova lite']))->assertOk()->assertSee('Nova Lite Phone')->assertDontSee('id="ai-search-banner"', false);

        // 2) AI understood filters that match nothing: plain search instead of an empty page.
        $this->get(route('shop', ['q' => 'Nova Lite Phone']))->assertOk()->assertSee('Nova Lite Phone')->assertDontSee('id="ai-search-banner"', false);
        Http::assertSentCount(2);

        // 3) Turned off in AI Settings: OpenAI is not called at all.
        app(AiSettings::class)->save(['search_enabled' => false]);
        $this->get(route('shop', ['q' => 'Nova Lite']))->assertOk()->assertSee('Nova Lite Phone');
        Http::assertSentCount(2);
    }

    public function test_chatbot_widget_hidden_when_turned_off(): void
    {
        $this->get(route('home'))->assertSee('id="chatbot"', false);

        app(AiSettings::class)->save(['chatbot_enabled' => false]);

        $this->get(route('home'))->assertDontSee('id="chatbot"', false);
    }
}
