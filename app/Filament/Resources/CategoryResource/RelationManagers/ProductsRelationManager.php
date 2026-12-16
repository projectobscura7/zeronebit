<?php

namespace App\Filament\Resources\CategoryResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';
    protected static ?string $recordTitleAttribute = 'title';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->limit(40)->searchable(),
                Tables\Columns\TextColumn::make('type')->badge()
                    ->color(fn (string $state): string => match($state){'camera'=>'success','lens'=>'info','accessory'=>'warning',default=>'gray'}),
                Tables\Columns\TextColumn::make('brand'),
                Tables\Columns\TextColumn::make('rating')->numeric()->label('Rating'),
                Tables\Columns\TextColumn::make('created_at')->dateTime('M j, Y')->label('Created'),
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil')
                    ->url(fn ($record) => url("/admin/products/{$record->slug}/edit"))
                    ->openUrlInNewTab(),
            ]);
    }
}
