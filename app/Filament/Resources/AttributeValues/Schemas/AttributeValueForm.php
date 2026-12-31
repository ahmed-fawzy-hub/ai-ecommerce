<?php

namespace App\Filament\Resources\AttributeValues\Schemas;

use Filament\Schemas\Schema;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class AttributeValueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('atribute_id')
                ->label('Attribute')
                ->relationship('attribute', 'name')
                ->searchable()
                ->preload()
                ->required(),
                TextInput::make('value')->required(),
            ]);
    }
}
