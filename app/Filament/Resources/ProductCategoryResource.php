<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductCategoryResource\Pages;
use App\Models\ProductCategory;
use App\Services\Ai\TaxonomyContentGenerator;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductCategoryResource extends Resource
{
    protected static ?string $model = ProductCategory::class;
    protected static ?string $navigationIcon = 'heroicon-o-folder';
    protected static ?string $navigationGroup = 'Taxonomy';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Product Categories';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make()->tabs([
                Forms\Components\Tabs\Tab::make('Details')->schema([
                    Forms\Components\Select::make('product_group_id')
                        ->relationship('group', 'name')->preload()->required(),
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('slug')->required()->maxLength(255),
                    Forms\Components\Select::make('icon')->options([
                        'fa-camera' => 'Camera', 'fa-microscope' => 'Lens', 'fa-tools' => 'Accessory',
                        'fa-star' => 'Star', 'fa-fire' => 'Trending', 'fa-trophy' => 'Award',
                        'fa-bolt' => 'Popular', 'fa-clock' => 'Recent',
                    ])->label('Icon'),
                    Forms\Components\Textarea::make('description')->columnSpanFull(),
                    Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
                ]),
                Forms\Components\Tabs\Tab::make('SEO & Content')->schema([
                    Forms\Components\Select::make('status')
                        ->label('Publication Status')
                        ->options(['published' => 'Published', 'draft' => 'Draft'])
                        ->default('draft')
                        ->required(),
                    Forms\Components\TextInput::make('seo_title')->maxLength(70)->label('SEO Title'),
                    Forms\Components\Textarea::make('meta_description')->maxLength(160)->label('Meta Description'),
                    Forms\Components\TextInput::make('focus_keyword')->label('Focus Keyword'),
                    Forms\Components\TextInput::make('image')->url()->label('Hero Image URL'),
                    Forms\Components\RichEditor::make('content')->label('Page Content')->columnSpanFull(),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('group.name')->label('Group')->sortable(),
                Tables\Columns\TextColumn::make('products_count')->counts('products')->label('Products')->sortable(),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'published' ? 'Published' : 'Draft')
                    ->color(fn ($state) => $state === 'published' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('sort_order')->numeric()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product_group_id')->relationship('group', 'name')->label('Group'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()])
            ->defaultSort('sort_order')->reorderable('sort_order');
    }

    public static function getRelations(): array { return []; }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductCategories::route('/'),
            'create' => Pages\CreateProductCategory::route('/create'),
            'edit' => Pages\EditProductCategory::route('/{record}/edit'),
        ];
    }
}
