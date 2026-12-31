<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Models\Category;
use Illuminate\Support\Str;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use App\Services\Frontend\AIService;
use App\Models\Brand;
use App\Services\AI\AiSettings;
use App\Services\AI\ContentGenerator;
use Filament\Forms\Components\KeyValue;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                ->schema([
                    Grid::make(2)
                    ->schema([
                TextInput::make('name')
                ->label('Product Name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $set) => $set('slug', Str::slug($state))),
                TextInput::make('slug')
                    ->required(),
                    TextInput::make('product_family')
                    ->label('Product Family')
                    ->helperText('Example: IPHONE15')
                    ->required(),
                    TextInput::make('color')
                    ->label('Producct Color')
                    ->placeholder('Example: Black')
                    ->required(),
                Select::make('category_id')
                    ->label('Category')
                    ->options(CategoryForm::getCategoryOptions())
                    ->searchable()
                    ->required(),
                Select::make('brand_id')
                    ->label('Brand')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                    Select::make('attributeValues')
                    ->label('Attributes')
                    ->multiple()
                    ->relationship('attributeValues', 'value')
                    ->getOptionLabelFromRecordUsing(fn ($record) =>
                    $record->attribute->name . ' : ' . $record->value)
                    ->preload()
                    ->searchable(),
                TextInput::make('sku')
                    ->label('SKU')
                    ->required(),
                TextInput::make('price')
                    ->required()
                    ->numeric(),
                TextInput::make('sale_price')
                    ->numeric()
                    ->default(0)
                    ->dehydrateStateUsing(fn ($state) => $state ?? null),
                TextInput::make('stock')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->dehydrateStateUsing(fn ($state) => $state ?? 0),
                FileUpload::make('image')
                    ->image()
                    ->disk('public')
                    ->directory('products'),
                Toggle::make('status')
                    ->default(true),
                    Toggle::make('featured'),
                    
                    ]),
                ]),
                Section::make('Description')
                ->key('description_section')
                ->headerActions([
                    Action::make('generate_ai_content')
                    ->label('Generate AI Content')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('primary')
                    ->action(function (Get $get, Set $set): void {
                        $productName = trim((string) $get('name'));

                        if ($productName === '') {
                            Notification::make()
                                ->title('Product name is required')
                                ->body('Please enter a product name before generating AI content.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $categoryId = $get('category_id');
                        $categoryName = $categoryId
                            ? (Category::find($categoryId)?->name ?? '')
                            : '';

                        $content = app(AIService::class)->generateProductContent($productName, $categoryName);

                        if (isset($content['error'])) {
                            Notification::make()
                                ->title('AI Generation Failed')
                                ->body($content['error'])
                                ->danger()
                                ->send();

                            return;
                        }

                        $set('description', $content['description'] ?? '');
                        $set('short_description', $content['short_description'] ?? '');
                        $set('meta_title', $content['meta_title'] ?? '');
                        $set('meta_description', $content['meta_description'] ?? '');
                        $set('meta_keywords', $content['meta_keywords'] ?? '');

                        Notification::make()
                            ->title('AI Content Generated')
                            ->body('Product descriptions and SEO fields have been populated.')
                            ->success()
                            ->send();
                    }),
                ])
                ->schema([
                    Textarea::make('description')
                    ->label('Description')
                    ->rows(4),
                    Textarea::make('short_description')
                    ->label('Short Description')
                    ->rows(4),
                ]),
                Section::make('SEO Settings')
                ->collapsed()
                ->schema([
                  TextInput::make('meta_title')
                  ->label('SEO Meta Title'),
                  TextInput::make('meta_keywords')
                  ->label('SEO Meta Keywords'),
                  Textarea::make('meta_description')
                  ->label('SEO Meta Description')
                  ->rows(3),  
                ]),
                Section::make('Key Features')
                ->key('key_features_section')
                ->description('Short highlights shown as a list on the product page.')
                ->collapsible()
                ->headerActions([
                    self::aiAction('generate_key_features', 'Generate Key Features', function (Get $get, Set $set, ContentGenerator $ai, array $context): string {
                        // Repeater items are keyed by UUID; a simple repeater wraps each value in its field name.
                        $set('key_features', collect($ai->keyFeatures(...$context))->mapWithKeys(fn ($feature) => [(string) Str::uuid() => ['feature' => $feature]])->all());

                        return 'Key features generated';
                    }),
                ])
                ->schema([
                    Repeater::make('key_features')
                    ->hiddenLabel()
                    ->simple(TextInput::make('feature')->required()->maxLength(200))
                    ->reorderable()
                    ->defaultItems(0)
                    ->addActionLabel('Add feature'),
                ]),
                Section::make('Product FAQs')
                ->key('faqs_section')
                ->description('Questions and answers shown on the product page.')
                ->collapsible()
                ->headerActions([
                    self::aiAction('generate_faqs', 'Generate FAQs', function (Get $get, Set $set, ContentGenerator $ai, array $context): string {
                        $set('faqs', collect($ai->faqs(...$context))->mapWithKeys(fn ($faq) => [(string) Str::uuid() => $faq])->all());

                        return 'FAQs generated';
                    }),
                ])
                ->schema([
                    Repeater::make('faqs')
                    ->hiddenLabel()
                    ->schema([
                        TextInput::make('question')->required()->maxLength(255),
                        Textarea::make('answer')->required()->rows(2),
                    ])
                    ->reorderable()
                    ->collapsible()
                    ->defaultItems(0)
                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                    ->addActionLabel('Add question'),
                ]),
                Section::make('Specifications')
                ->key('specifications_section')
                ->description('Paste the link of this product on the brand website, then let AI read the specifications from it.')
                ->collapsible()
                ->headerActions([
                    self::aiAction('generate_specifications', 'Get Specs from Brand Website', function (Get $get, Set $set, ContentGenerator $ai, array $context): string {
                        $url = trim((string) $get('specs_source_url'));

                        if ($url === '') {
                            throw new \RuntimeException('Paste the brand website link first.');
                        }

                        $set('specifications', $ai->specifications($url, $context[0], $context[2]));

                        return 'Specifications imported';
                    }),
                ])
                ->schema([
                    TextInput::make('specs_source_url')
                    ->label('Brand website product link')
                    ->url()
                    ->maxLength(500)
                    ->placeholder('https://www.brand.com/product-page'),
                    KeyValue::make('specifications')
                    ->keyLabel('Specification')
                    ->valueLabel('Value')
                    ->reorderable()
                    ->addActionLabel('Add row'),
                ]),
                Section::make('Product Images')
                ->schema([
                  Repeater::make('images')
                  ->relationship()
                  ->schema([
                    FileUpload::make('image')
                    ->image()
                    ->directory('products')
                    ->disk('public')
                    ->visibility('public')
                    ->required(),
                    TextInput::make('position')
                    ->numeric()
                    ->default(1)
                    ->dehydrateStateUsing(fn ($state) => $state ?? 1),
                    TextInput::make('alt_text'),
                    Toggle::make('status')
                    ->default(true),
                  ])->columns(2),  
                ]),
                Section::make('Product Variants')
                ->schema([
                    Repeater::make('variants')
                    ->relationship()
                    ->schema([
                        TextInput::make('size')
                        ->required(),
                        TextInput::make('sku')
                        ->required()
                        ->numeric(),
                        TextInput::make('price')
                        ->numeric()
                        ->required(),
                        TextInput::make('stock')
                        ->required()
                        ->default(0),
                        TextInput::make('position')
                        ->numeric()
                        ->default(1)
                        ->required()
                        ->dehydrateStateUsing(fn ($state) => $state ?? 1),
                        Toggle::make('status')
                        ->default(true),
                    ])->columns(2),
                ]),
            ]);
    }

    /**
     * A section header button that runs one AI generator with the product's name, category, brand and description.
     *
     * @param  \Closure(Get, Set, ContentGenerator, array{0: string, 1: string, 2: string, 3: string}): string  $run  returns the success title
     */
    protected static function aiAction(string $name, string $label, \Closure $run): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedSparkles)
            ->visible(fn () => app(AiSettings::class)->enabled())
            ->action(function (Get $get, Set $set) use ($run): void {
                $productName = trim((string) $get('name'));

                if ($productName === '') {
                    Notification::make()->title('Product name is required')->body('Please enter a product name first.')->warning()->send();

                    return;
                }

                $context = [
                    $productName,
                    $get('category_id') ? (Category::find($get('category_id'))?->name ?? '') : '',
                    $get('brand_id') ? (Brand::find($get('brand_id'))?->name ?? '') : '',
                    trim((string) $get('description')),
                ];

                try {
                    $title = $run($get, $set, app(ContentGenerator::class), $context);
                } catch (\RuntimeException $e) {
                    Notification::make()->title('AI Generation Failed')->body($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title($title)->body('Review the result, then save the product.')->success()->send();
            });
    }
}
