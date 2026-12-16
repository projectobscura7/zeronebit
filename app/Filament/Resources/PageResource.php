<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Pages';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Content')->schema([
                Forms\Components\TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                Forms\Components\TextInput::make('slug')->required()->maxLength(255),
                Forms\Components\Select::make('status')
                    ->options(['published' => 'Published', 'draft' => 'Draft'])
                    ->default('published')->required(),
                Forms\Components\Select::make('template')
                    ->options(static::getTemplateOptions())->default('default')
                    ->helperText('Templates from resources/views/pages/templates/'),
                Forms\Components\RichEditor::make('content')->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Navigation')->schema([
                Forms\Components\Select::make('parent_id')
                    ->label('Parent Page')
                    ->relationship('parent', 'title')
                    ->searchable()->preload()
                    ->helperText('Make this a sub-page of another page'),
                Forms\Components\TextInput::make('navigation_label')
                    ->label('Menu Label')
                    ->helperText('Shorter label for header/footer menus. Uses title if empty.')
                    ->maxLength(50),
                Forms\Components\Toggle::make('show_in_header')->label('Show in Header')->onColor('success'),
                Forms\Components\Toggle::make('show_in_footer')->label('Show in Footer')->onColor('success'),
                Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->label('Sort Order'),
            ])->columns(2),

            Forms\Components\Section::make('SEO')->schema([
                Forms\Components\TextInput::make('meta_title')->maxLength(70)->label('SEO Title'),
                Forms\Components\Textarea::make('meta_description')->maxLength(160)->label('Meta Description'),
                Forms\Components\TextInput::make('featured_image')->url()->label('Featured Image URL'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('slug')->searchable(),
                Tables\Columns\TextColumn::make('parent.title')->label('Parent')->default('—'),
                Tables\Columns\TextColumn::make('status')->badge()->colors(['published' => 'success', 'draft' => 'warning']),
                Tables\Columns\IconColumn::make('show_in_header')->label('Header')->boolean()->trueIcon('heroicon-o-eye')->falseIcon('heroicon-o-eye-slash')->trueColor('success'),
                Tables\Columns\IconColumn::make('show_in_footer')->label('Footer')->boolean()->trueIcon('heroicon-o-eye')->falseIcon('heroicon-o-eye-slash')->trueColor('success'),
                Tables\Columns\TextColumn::make('sort_order')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('template'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getRelations(): array { return []; }

    public static function getTemplateOptions(): array
    {
        $templates = [];
        $path = resource_path('views/pages/templates');
        if (is_dir($path)) foreach (glob("{$path}/*.blade.php") as $file) {
            $name = basename($file, '.blade.php');
            $templates[$name] = ucwords(str_replace('-', ' ', $name));
        }
        return !empty($templates) ? $templates : ['default' => 'Default'];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
