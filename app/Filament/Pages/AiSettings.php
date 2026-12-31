<?php

namespace App\Filament\Pages;

use App\Services\AI\AiSettings as Settings;
use App\Services\AI\OpenAIClient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use RuntimeException;

/**
 * Admin page for the OpenAI model, limits, writing style and the prompt of every AI feature.
 */
class AiSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'AI Settings';

    protected static ?string $title = 'AI Settings';

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.ai-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public const MODELS = [
        'gpt-4.1-mini' => 'GPT-4.1 mini (fast, low cost — recommended)',
        'gpt-4.1-nano' => 'GPT-4.1 nano (cheapest)',
        'gpt-4.1' => 'GPT-4.1 (best quality, higher cost)',
        'gpt-4o-mini' => 'GPT-4o mini',
        'gpt-4o' => 'GPT-4o',
    ];

    public function mount(Settings $settings): void
    {
        $this->form->fill(Arr::undot($settings->all()));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('ai')->tabs([
                    Tab::make('General')->icon(Heroicon::OutlinedCog6Tooth)->schema([
                        Section::make('Features')->schema([
                            Toggle::make('enabled')->label('Enable AI features')->helperText('Turns every AI button and feature on or off.'),
                            Toggle::make('search_enabled')->label('AI natural language search on the shop page'),
                            Toggle::make('chatbot_enabled')->label('AI shopping assistant (chatbot)'),
                        ])->columns(3),
                        Section::make('OpenAI model')
                            ->description('The API key itself stays in the .env file (OPENAI_API_KEY) and is never shown here.')
                            ->schema([
                                Select::make('model')->options(self::MODELS)->required()->native(false),
                                TextInput::make('temperature')->label('Creativity (temperature)')->numeric()->minValue(0)->maxValue(1.5)->step(0.1)->required()
                                    ->helperText('0 = precise and repeatable, 1 = more creative.'),
                                TextInput::make('max_tokens')->label('Max answer length (tokens)')->integer()->minValue(100)->maxValue(4000)->required()
                                    ->helperText('About 750 words per 1000 tokens. Higher costs more.'),
                            ])->columns(3),
                    ]),
                    Tab::make('Writing style')->icon(Heroicon::OutlinedPencilSquare)->schema([
                        Grid::make(3)->schema([
                            TextInput::make('language')->required()->maxLength(50)->helperText('e.g. English, Arabic'),
                            TextInput::make('tone')->required()->maxLength(100)->helperText('e.g. friendly, luxury, technical'),
                            TextInput::make('audience')->required()->maxLength(100)->helperText('e.g. young gamers, families'),
                            TextInput::make('description_words')->label('Description length (words)')->integer()->minValue(30)->maxValue(1000)->required()
                                ->helperText('About how many words product and category descriptions should have.'),
                            TextInput::make('keyword_count')->label('Number of SEO keywords')->integer()->minValue(1)->maxValue(30)->required(),
                        ]),
                        Textarea::make('extra_instructions')->rows(4)->maxLength(1000)
                            ->helperText('Rules added to every generated text, e.g. "Never mention competitors. Prices are in USD."'),
                    ]),
                    Tab::make('Prompts')->icon(Heroicon::OutlinedChatBubbleLeftRight)->schema([
                        Section::make()
                            ->description('Placeholders: {name}, {category}, {brand}, {description}, {page_text}. The answer format (JSON) is added automatically, so you only describe what to write.')
                            ->schema([
                                Textarea::make('prompts.product_content')->label('Product content (description + SEO)')->rows(3)->required(),
                                Textarea::make('prompts.category_content')->label('Category details')->rows(3)->required(),
                                Textarea::make('prompts.key_features')->label('Key features')->rows(3)->required(),
                                Textarea::make('prompts.faqs')->label('Product FAQs')->rows(3)->required(),
                                Textarea::make('prompts.specifications')->label('Specifications from brand website')->rows(3)->required()
                                    ->helperText('Must contain {page_text}: the text of the brand page.'),
                                Textarea::make('prompts.search')->label('Natural language search')->rows(2)->required(),
                            ]),
                    ]),
                ])->persistTabInQueryString(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testConnection')
                ->label('Test OpenAI connection')
                ->icon(Heroicon::OutlinedSignal)
                ->color('gray')
                ->action(function (OpenAIClient $client): void {
                    try {
                        $client->json('Return only JSON.', 'Return {"ok": true}', ['max_tokens' => 20]);
                        Notification::make()->title('OpenAI is working')->success()->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->title('OpenAI connection failed')->body($e->getMessage())->danger()->send();
                    }
                }),
            Action::make('resetDefaults')
                ->label('Reset to defaults')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('All AI settings and prompts go back to their original values.')
                ->action(function (Settings $settings): void {
                    \App\Models\AiSetting::query()->delete();
                    $settings->save([]);
                    $this->form->fill(Arr::undot($settings->all()));
                    Notification::make()->title('AI settings reset')->success()->send();
                }),
        ];
    }

    public function save(Settings $settings): void
    {
        $data = $this->form->getState();

        if (! str_contains((string) Arr::get($data, 'prompts.specifications'), '{page_text}')) {
            Notification::make()->title('The specifications prompt must contain {page_text}')->danger()->send();

            return;
        }

        $settings->save($data);

        Notification::make()->title('AI settings saved')->success()->send();
    }
}
