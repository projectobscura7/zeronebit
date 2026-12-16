<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PipelineRelationManager extends RelationManager
{
    protected static string $relationship = 'pipeline';
    protected static ?string $title = 'Content Pipeline';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('pipeline_stage')->label('Stage')
                ->options(['draft' => 'Draft', 'research' => 'Research', 'writing' => 'Writing', 'review' => 'Review', 'published' => 'Published']),
            Forms\Components\TextInput::make('focus_keyword')->maxLength(255),
            Forms\Components\TextInput::make('seo_intent')->maxLength(255)->label('SEO Intent'),
            Forms\Components\Textarea::make('gap_brief')->label('Gap Brief')->columnSpanFull(),
            Forms\Components\Select::make('ai_overview_package')->label('AI Package')
                ->options(['basic' => 'Basic', 'standard' => 'Standard', 'premium' => 'Premium']),
            Forms\Components\Select::make('output_format')->label('Output Format')
                ->options(['standard' => 'Standard', 'comparison' => 'Comparison', 'review' => 'Review', 'guide' => 'Guide']),
            Forms\Components\TextInput::make('prompt_profile')->maxLength(255)->label('Prompt Profile'),
            Forms\Components\TextInput::make('schema_type_hint')->maxLength(255)->label('Schema Type'),
            Forms\Components\KeyValue::make('internal_link_suggestions')->label('Internal Link Suggestions')->columnSpanFull(),
            Forms\Components\KeyValue::make('seo_quick_wins')->label('SEO Quick Wins')->columnSpanFull(),
            Forms\Components\KeyValue::make('seo_internal_targets')->label('SEO Internal Targets')->columnSpanFull(),
            Forms\Components\TextInput::make('gap_quality_gate')->label('Quality Gate'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('focus_keyword')
            ->columns([
                Tables\Columns\TextColumn::make('pipeline_stage')->badge(),
                Tables\Columns\TextColumn::make('focus_keyword')->searchable(),
                Tables\Columns\TextColumn::make('output_format'),
                Tables\Columns\TextColumn::make('seo_intent')->limit(30),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
