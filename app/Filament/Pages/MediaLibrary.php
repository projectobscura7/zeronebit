<?php

namespace App\Filament\Pages;

use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaLibrary extends Page implements Tables\Contracts\HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationGroup = 'Content';
    protected static ?int $navigationSort = 5;
    protected static ?string $title = 'Media Library';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.media-library';

    public function getTitle(): string|Htmlable { return 'Media Library'; }

    public function table(Table $table): Table
    {
        return $table
            ->query(Media::query()->latest())
            ->columns([
                Tables\Columns\ImageColumn::make('preview')
                    ->label('')
                    ->getStateUsing(fn (Media $record) => $record->getUrl())
                    ->size(80),
                Tables\Columns\TextColumn::make('usage')
                    ->label('Used?')
                    ->getStateUsing(function (Media $record): string {
                        $url = $record->getUrl();
                        $used = \App\Models\Product::where('thumbnail_url', $url)
                            ->orWhere('content', 'like', "%{$url}%")
                            ->count();
                        return $used > 0 ? "✓ ({$used})" : '—';
                    })
                    ->color(fn (string $state): string => $state === '—' ? 'gray' : 'success'),
                Tables\Columns\TextColumn::make('file_name')->label('File')->searchable()->limit(25),
                Tables\Columns\TextColumn::make('collection_name')->label('Collection')->badge(),
                Tables\Columns\TextColumn::make('linked_to')
                    ->label('Linked To')
                    ->formatStateUsing(function (Media $record): string {
                        if (!$record->model_type || !$record->model_id) return '—';
                        try {
                            return match(class_basename($record->model_type)) {
                                'Product' => '<a href="'.url("/admin/products/{$record->model->slug}/edit").'" target="_blank" style="color:#667eea">'.$record->model->title.'</a>',
                                'Page' => '<a href="'.url("/admin/pages/{$record->model->slug}/edit").'" target="_blank" style="color:#667eea">'.$record->model->title.'</a>',
                                default => class_basename($record->model_type).' #'.$record->model_id,
                            };
                        } catch (\Throwable) {
                            return class_basename($record->model_type).' #'.$record->model_id;
                        }
                    })
                    ->html(),
                Tables\Columns\TextColumn::make('size')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state): string => $state >= 1048576 ? round($state / 1048576, 1).' MB' : round($state / 1024).' KB'),
                Tables\Columns\TextColumn::make('alt_text')
                    ->label('Alt Text')
                    ->getStateUsing(fn (Media $record): string => $record->getCustomProperty('alt_text', ''))
                    ->limit(40)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('ai_tags')
                    ->label('AI Tags')
                    ->getStateUsing(fn (Media $record): string => implode(', ', $record->getCustomProperty('ai_tags', [])))
                    ->limit(30)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('mime_type')->label('Type'),
                Tables\Columns\TextColumn::make('created_at')->label('Uploaded')->dateTime('M j, Y H:i'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('collection_name')->options([
                    'thumbnail' => 'Thumbnail', 'gallery' => 'Gallery', 'featured' => 'Featured',
                ]),
                Tables\Filters\Filter::make('orphan')
                    ->label('Unassigned')
                    ->query(fn (Builder $query) => $query->where('model_id', 0)),
            ])
            ->actions([
                Tables\Actions\Action::make('preview')
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (Media $r) => $r->file_name)
                    ->modalContent(fn (Media $r) => view('filament.pages.media-preview', ['media' => $r]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Tables\Actions\Action::make('copy_url')
                    ->label('Copy URL')
                    ->icon('heroicon-o-clipboard')
                    ->modalHeading('Image URL')
                    ->modalContent(fn (Media $record) => view('filament.pages.media-copy-url', ['url' => $record->getUrl()]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Tables\Actions\Action::make('ai_alt_text')
                    ->label('Set Alt Text')
                    ->icon('heroicon-o-sparkles')
                    ->action(function (Media $record): void {
                        // First try: use focus keyword from attached product's SEO
                        $focusKeyword = null;
                        try {
                            if ($record->model_type === Product::class && $record->model_id) {
                                $product = Product::find($record->model_id);
                                if ($product && $product->seo && !empty($product->seo->focus_keyword)) {
                                    $focusKeyword = $product->seo->focus_keyword;
                                }
                            }
                        } catch (\Throwable) {}

                        if ($focusKeyword) {
                            $record->setCustomProperty('alt_text', $focusKeyword);
                            $record->save();
                            Notification::make()->title('Alt text set from post SEO')->body($focusKeyword)->success()->send();
                            return;
                        }

                        // Fallback: AI generation
                        $client = app(\App\Services\Ai\GeminiClient::class);
                        $result = $client->analyzeImage($record->getUrl(), 'alt_text');
                        if ($result && !empty($result['alt_text'])) {
                            $record->setCustomProperty('alt_text', $result['alt_text']);
                            $record->save();
                            Notification::make()->title('Alt text generated by AI')->body($result['alt_text'])->success()->send();
                        } else {
                            Notification::make()->title('Failed')->body('No focus keyword found and AI could not generate alt text.')->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('ai_tag')
                    ->label('AI Tag')
                    ->icon('heroicon-o-tag')
                    ->action(function (Media $record): void {
                        $client = app(\App\Services\Ai\GeminiClient::class);
                        $result = $client->analyzeImage($record->getUrl(), 'tags');
                        if ($result && !empty($result['tags'])) {
                            $record->setCustomProperty('ai_tags', $result['tags']);
                            $record->save();
                            \Filament\Notifications\Notification::make()->title('Tags assigned')->body(implode(', ', $result['tags']))->success()->send();
                        } else {
                            \Filament\Notifications\Notification::make()->title('Failed')->body('AI could not classify this image.')->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('ai_match')
                    ->label('Match Product')
                    ->icon('heroicon-o-magnifying-glass-circle')
                    ->action(function (Media $record): void {
                        $client = app(\App\Services\Ai\GeminiClient::class);
                        $result = $client->analyzeImage($record->getUrl(), 'match');
                        if ($result) {
                            $info = json_encode($result, JSON_PRETTY_PRINT);
                            $record->setCustomProperty('ai_match', $result);
                            $record->save();
                            \Filament\Notifications\Notification::make()->title('AI Analysis')->body("Detected: {$result['type']} {$result['brand']} {$result['model']}")->success()->send();
                        } else {
                            \Filament\Notifications\Notification::make()->title('Failed')->body('AI could not identify this image.')->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('sync_post')
                    ->label('Sync to Post')
                    ->icon('heroicon-o-link')
                    ->form([
                        Select::make('target_product_id')
                            ->label('Search & select product')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search, Media $record): array {
                                // AI detection
                                $hints = [];
                                try {
                                    $client = app(\App\Services\Ai\GeminiClient::class);
                                    $ai = $client->analyzeImage($record->getUrl(), 'match');
                                    $hints = $ai ?: [];
                                } catch (\Throwable) {}
                                $typeHint = $hints['type'] ?? '';
                                $brandHint = $hints['brand'] ?? '';
                                $modelHint = $hints['model'] ?? '';
                                // Build query based on AI hints
                                $query = Product::query()->limit(20);
                                if ($typeHint && in_array($typeHint, ['camera','lens','accessory'])) {
                                    $query->where('type', $typeHint);
                                }
                                if ($search) {
                                    $query->where(function ($q) use ($search) {
                                        $q->where('title', 'like', "%{$search}%")
                                          ->orWhere('brand', 'like', "%{$search}%");
                                    });
                                } elseif ($brandHint || $modelHint) {
                                    $query->where(function ($q) use ($brandHint, $modelHint) {
                                        if ($brandHint) $q->orWhere('brand', 'like', "%{$brandHint}%");
                                        if ($modelHint) $q->orWhere('title', 'like', "%{$modelHint}%");
                                    });
                                }
                                return $query->get()->mapWithKeys(fn ($p) => [
                                    $p->id => "{$p->title} [{$p->type}" . ($p->brand ? ", {$p->brand}" : '') . ']'
                                ])->toArray();
                            })
                            ->required(),
                    ])
                    ->action(function (Media $record, array $data): void {
                        $product = Product::find($data['target_product_id']);
                        if (!$product) return;
                        // Reassign media to this product
                        $record->model_type = Product::class;
                        $record->model_id = $product->id;
                        $record->save();
                        Notification::make()->title('Attached!')->body("Image linked to {$product->title}")->success()->send();
                    })
                    ->modalHeading('Sync Image to Post')
                    ->modalDescription('AI will suggest products matching this image. Type to search manually.'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulk_alt_text')
                    ->label('Generate Alt Text')
                    ->icon('heroicon-o-sparkles')
                    ->action(function ($records): void {
                        $client = app(\App\Services\Ai\GeminiClient::class);
                        $done = 0;
                        foreach ($records as $record) {
                            $result = $client->analyzeImage($record->getUrl(), 'alt_text');
                            if ($result && !empty($result['alt_text'])) {
                                $record->setCustomProperty('alt_text', $result['alt_text']);
                                $record->save();
                                $done++;
                            }
                        }
                        \Filament\Notifications\Notification::make()->title("Alt text generated for {$done} images")->success()->send();
                    }),
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('upload')
                    ->label('Upload Image')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        \Filament\Forms\Components\FileUpload::make('file')
                            ->image()->required()->label('Choose Image')
                            ->disk('public')->directory('media')->preserveFilenames(),
                        Select::make('product_id')
                            ->label('Attach to Product')
                            ->searchable()
                            ->options(fn () => Product::latest()->take(50)->get()->mapWithKeys(fn ($p) => [$p->id => "{$p->title}"]))
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $product = Product::find($data['product_id']);
                        if ($product && !empty($data['file'])) {
                            $filePath = \Illuminate\Support\Facades\Storage::disk('public')->path($data['file']);
                            $product->addMedia($filePath)
                                ->usingFileName(basename($data['file']))
                                ->toMediaCollection('thumbnail');
                            Notification::make()->title('Uploaded!')->body("Image attached to {$product->title}")->success()->send();
                        }
                    })
                    ->modalHeading('Upload & Attach Image')
                    ->modalDescription('Upload an image and attach it directly to a product.'),
            ]);
    }
}
