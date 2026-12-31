<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Illuminate\Support\Str;
use App\Models\Category;
use App\Services\AI\AiSettings;
use App\Services\AI\ContentGenerator;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                
                TextInput::make('name')
                ->label('Category Name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                TextInput::make('slug')
                    ->required(),
                Select::make('parent_id')
                    ->label('Parent Category')
                    ->options(self::getCategoryOptions())
                    ->searchable()
                    ->default(null),
                FileUpload::make('image')
                    ->image()
                    ->disk('public')
                    ->directory('categories'),
                
                TextInput::make('position')
                    ->numeric()
                    ->default(0),
                Toggle::make('status')
                    ->default(true),
                Section::make('Content & SEO')
                    ->key('category_content_section')
                    ->columnSpanFull()
                    ->headerActions([
                        Action::make('generate_category_content')
                            ->label('Generate with AI')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->visible(fn () => app(AiSettings::class)->enabled())
                            ->action(function (Get $get, Set $set): void {
                                $name = trim((string) $get('name'));

                                if ($name === '') {
                                    Notification::make()->title('Category name is required')->body('Enter the category name first.')->warning()->send();

                                    return;
                                }

                                $parent = $get('parent_id') ? (Category::find($get('parent_id'))?->name ?? '') : '';

                                try {
                                    $content = app(ContentGenerator::class)->categoryContent($name, $parent);
                                } catch (\RuntimeException $e) {
                                    Notification::make()->title('AI Generation Failed')->body($e->getMessage())->danger()->send();

                                    return;
                                }

                                foreach ($content as $field => $value) {
                                    $set($field, $value);
                                }

                                Notification::make()->title('Category content generated')->body('Review the text, then save.')->success()->send();
                            }),
                    ])
                    ->schema([
                        Textarea::make('description')->rows(5),
                        TextInput::make('meta_title')->maxLength(255),
                        Textarea::make('meta_description')->rows(2)->maxLength(255),
                        TextInput::make('meta_keywords')->maxLength(255),
                    ]),
            ]);
    }
    public static function getCategoryOptions($parentId = null, $prefix =''): array
    {
        $categories = Category::where('parent_id', $parentId)->orderBy('position')->get();
        $options = [];
        foreach ($categories as $category) {
            $options[$category->id] = $prefix . $category->name;
            $options += self::getCategoryOptions($category->id, $prefix . '----');
        }
        return $options;
    }
}
