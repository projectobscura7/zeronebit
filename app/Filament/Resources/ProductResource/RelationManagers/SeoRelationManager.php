<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SeoRelationManager extends RelationManager
{
    protected static string $relationship = 'seo';
    protected static ?string $title = 'SEO Metadata';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('focus_keyword')->maxLength(255),
            Forms\Components\TextInput::make('title')->maxLength(70)->helperText('SEO Title (50-70 chars)'),
            Forms\Components\Textarea::make('description')->maxLength(160)->helperText('Meta Description (120-160 chars)'),
            Forms\Components\TextInput::make('seo_score')->numeric()->minValue(0)->maxValue(100)->label('SEO Score'),
            Forms\Components\Toggle::make('pillar_content')->label('Pillar Content'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('focus_keyword')
            ->columns([
                Tables\Columns\TextColumn::make('focus_keyword')->searchable(),
                Tables\Columns\TextColumn::make('title')->limit(40),
                Tables\Columns\TextColumn::make('seo_score'),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
