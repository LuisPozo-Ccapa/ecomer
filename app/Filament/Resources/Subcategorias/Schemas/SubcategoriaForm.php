<?php

namespace App\Filament\Resources\Subcategorias\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SubcategoriaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        TextInput::make('nombre')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($set, $state) => $set('slug', Str::slug($state))),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('categoria_id')
                            ->label('Categoría')
                            ->relationship('categoria', 'nombre')
                            ->required()
                            ->searchable()
                            ->preload(),
                        TextInput::make('orden')
                            ->numeric()
                            ->default(0),
                        Toggle::make('activa')
                            ->default(true),
                        Textarea::make('descripcion')
                            ->rows(3)
                            ->columnSpanFull(),
                        FileUpload::make('imagen')
                            ->webp5Mb('subcategorias')
                            ->helperText('📐 Medida óptima: 600 × 600 px (1:1). WebP, máx. 5 MB.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
