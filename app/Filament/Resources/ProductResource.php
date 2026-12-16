<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-camera';
    protected static ?string $navigationGroup = 'Content';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'title';

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'brand'];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Classification')
                    ->description('Assign type, category, and tier')
                    ->schema([
                        Forms\Components\Select::make('product_group_id')
                            ->label('Product Group')
                            ->relationship('group', 'name')
                            ->preload()
                            ->live()
                            ->required()
                            ->createOptionForm([Forms\Components\TextInput::make('name')->required(),Forms\Components\TextInput::make('slug')->required(),Forms\Components\TextInput::make('sort_order')->numeric()->default(0)])
                            ->afterStateUpdated(fn ($set) => [
                                $set('product_type_id', null),
                                $set('product_category_id', null),
                                $set('product_tier_id', null),
                            ]),
                        Forms\Components\Select::make('product_type_id')
                            ->label('Type')
                            ->relationship('productType', 'name', fn ($query, $get) => $query->where('product_group_id', $get('product_group_id')))
                            ->preload()
                            ->createOptionForm([Forms\Components\TextInput::make('name')->required(),Forms\Components\TextInput::make('slug')->required(),Forms\Components\TextInput::make('sort_order')->numeric()->default(0)])
                            ->createOptionUsing(function ($data, $get) { return \App\Models\ProductType::create($data + ['product_group_id' => $get('product_group_id'), 'status' => 'published'])->id; }),
                        Forms\Components\Select::make('product_category_id')
                            ->label('Category')
                            ->relationship('productCategory', 'name', fn ($query, $get) => $query->where('product_group_id', $get('product_group_id')))
                            ->preload()
                            ->createOptionForm([Forms\Components\TextInput::make('name')->required(),Forms\Components\TextInput::make('slug')->required(),Forms\Components\TextInput::make('sort_order')->numeric()->default(0)])
                            ->createOptionUsing(function ($data, $get) { return \App\Models\ProductCategory::create($data + ['product_group_id' => $get('product_group_id'), 'status' => 'published'])->id; }),
                        Forms\Components\Select::make('product_tier_id')
                            ->label('Tier')
                            ->relationship('productTier', 'name', fn ($query, $get) => $query->where('product_group_id', $get('product_group_id')))
                            ->preload()
                            ->createOptionForm([Forms\Components\TextInput::make('name')->required(),Forms\Components\TextInput::make('slug')->required(),Forms\Components\TextInput::make('sort_order')->numeric()->default(0)])
                            ->createOptionUsing(function ($data, $get) { return \App\Models\ProductTier::create($data + ['product_group_id' => $get('product_group_id'), 'status' => 'published'])->id; }),
                    ])->columns(2),

                Forms\Components\Section::make('Content')
                    ->schema([
                        Forms\Components\TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                        Forms\Components\TextInput::make('slug')->required()->maxLength(255),
                        Forms\Components\Select::make('type')
                            ->options(['camera' => 'Camera', 'lens' => 'Lens', 'accessory' => 'Accessory'])
                            ->required(),
                        Forms\Components\TextInput::make('brand')->maxLength(255),
                        Forms\Components\TextInput::make('badge')->maxLength(255)->label('Badge'),
                        Forms\Components\TextInput::make('subtitle')->maxLength(255)->columnSpanFull(),
                        Forms\Components\RichEditor::make('content')->columnSpanFull(),
                        Forms\Components\Textarea::make('excerpt')->columnSpanFull(),
                        Forms\Components\TextInput::make('thumbnail_url')
                            ->label('Image URL (fallback)')
                            ->maxLength(500)
                            ->placeholder('https://...')
                            ->helperText('Used only if no image uploaded.'),
                        \Filament\Forms\Components\SpatieMediaLibraryFileUpload::make('thumbnail')
                            ->collection('thumbnail')
                            ->label('Upload Image')
                            ->image()
                            ->imageResizeMode('cover')
                            ->imageCropAspectRatio('16:10')
                            ->imageResizeTargetWidth('1200')
                            ->imageResizeTargetHeight('750')
                            ->columnSpanFull(),
                    ])->columns(3),

                Forms\Components\Section::make('Rating & Affiliate')
                    ->schema([
                        Forms\Components\TextInput::make('rating')->numeric()->minValue(0)->maxValue(5)->step(0.1),
                        Forms\Components\TextInput::make('amazon_link')->maxLength(255)->label('Amazon Affiliate Link'),
                        Forms\Components\KeyValue::make('amazon_links_in_content')->columnSpanFull()->label('Amazon Links in Content (JSON)'),
                        Forms\Components\KeyValue::make('specs')->columnSpanFull()->label('Specifications'),
                    ])->columns(2),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['group','productType','productCategory','productTier','seo']))
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->limit(40)->sortable(),
                Tables\Columns\TextColumn::make('type')->badge()
                    ->color(fn ($state) => match($state) { 'camera' => 'success', 'lens' => 'info', 'accessory' => 'warning', default => 'gray' }),
                Tables\Columns\TextColumn::make('brand')->searchable()->toggleable(),
                Tables\Columns\IconColumn::make('content')->boolean()
                    ->label('Content')
                    ->state(fn (Product $record) => !empty($record->content))
                    ->trueIcon('heroicon-o-document-check')
                    ->falseIcon('heroicon-o-document')
                    ->trueColor('success')
                    ->falseColor('gray'),
                Tables\Columns\TextColumn::make('ai_modules_status')
                    ->label('AI Sections')
                    ->badge()
                    ->state(function (Product $record): string {
                        $active = array_intersect_key(
                            is_array($record->ai_modules) ? $record->ai_modules : [],
                            \App\Services\Ai\AiSlashModuleService::COMMANDS
                        );
                        $total = count(\App\Services\Ai\AiSlashModuleService::COMMANDS);
                        $count = count($active);
                        return $count > 0 ? "{$count}/{$total} AI Custom" : "{$total}/{$total} Auto-Ready";
                    })
                    ->color(fn (Product $record) => !empty($record->ai_modules) ? 'success' : 'info'),
                Tables\Columns\TextColumn::make('seo.seo_score')
                    ->label('SEO')
                    ->numeric()
                    ->sortable()
                    ->color(static fn ($state) => $state>=80?'success':($state>=50?'warning':'danger')),
                Tables\Columns\TextColumn::make('rating')->numeric()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('group.name')->label('Group')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('productType.name')->label('Type')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('productCategory.name')->label('Category')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('productTier.name')->label('Tier')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options(['camera' => 'Camera', 'lens' => 'Lens', 'accessory' => 'Accessory']),
                Tables\Filters\SelectFilter::make('product_group_id')
                    ->label('Group')->relationship('group', 'name'),
                Tables\Filters\SelectFilter::make('product_type_id')
                    ->label('Product Type')->relationship('productType', 'name'),
                Tables\Filters\SelectFilter::make('product_tier_id')
                    ->label('Tier')->relationship('productTier', 'name'),
                Filter::make('no_content')
                    ->label('No Content')
                    ->query(fn ($q) => $q->whereNull('content')->orWhere('content',''))
                    ->toggle(),
                Filter::make('no_seo')
                    ->label('No SEO')
                    ->query(fn ($q) => $q->whereDoesntHave('seo'))
                    ->toggle(),
            ])
            ->actions([
                Tables\Actions\Action::make('runSlashAi')
                    ->label('/Slash AI')
                    ->icon('heroicon-o-sparkles')
                    ->color('success')
                    ->form([
                        Forms\Components\Select::make('command')
                            ->label('Slash Command to Generate')
                            ->options([
                                '/all' => '🚀 /all — Generate All 5 Review Sections',
                                '/overview' => '⚡ /overview — Verdict, 6-Axis Scorecard & Buy/Skip',
                                '/explore' => '🔬 /explore — Product Architecture & X-Ray',
                                '/BTS' => '🎬 /BTS — Behind The Scenes + Pro Camera Settings',
                                '/versus' => '⚔️ /versus — Head-to-Head Rival Matrix',
                                '/faq' => '🛡️ /faq — Buyer Q&A + Used Inspection Guide',
                            ])
                            ->default('/all')
                            ->required(),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $cmd = $data['command'] ?? '/all';
                        app(\App\Services\Ai\AiSlashModuleService::class)->generateModulesForProduct(
                            $record,
                            $cmd,
                            $record->thumbnail_url
                        );
                        \Filament\Notifications\Notification::make()
                            ->title("AI 2.0 {$cmd} generated for {$record->title}")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('view')
                    ->label('View')
                    ->url(fn (Product $record) => $record->url())
                    ->openUrlInNewTab()
                    ->icon('heroicon-o-arrow-top-right-on-square'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('upgradeAi2')
                        ->label('🚀 Upgrade to AI 2.0 (/all)')
                        ->icon('heroicon-o-sparkles')
                        ->color('success')
                        ->action(function ($records): void {
                            $service = app(\App\Services\Ai\AiSlashModuleService::class);
                            $count = 0;
                            foreach ($records as $record) {
                                $service->generateModulesForProduct($record, '/all', $record->thumbnail_url);
                                $count++;
                            }
                            \Filament\Notifications\Notification::make()
                                ->title("Upgraded {$count} products with all 8 AI Slash Modules!")
                                ->success()
                                ->send();
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('classify')
                        ->label('Assign Group')
                        ->form([
                            Forms\Components\Select::make('product_group_id')
                                ->label('Group')
                                ->relationship('group', 'name')
                                ->required(),
                        ])
                        ->action(fn ($records, $data) => $records->each->update($data)),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SeoRelationManager::class,
            RelationManagers\PipelineRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
