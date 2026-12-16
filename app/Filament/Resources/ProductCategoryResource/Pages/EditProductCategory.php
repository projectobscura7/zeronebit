<?php

namespace App\Filament\Resources\ProductCategoryResource\Pages;

use App\Filament\Resources\ProductCategoryResource;
use App\Services\Ai\TaxonomyContentGenerator;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProductCategory extends EditRecord
{
    protected static string $resource = ProductCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generateSeo')
                ->label('Generate SEO Content')
                ->icon('heroicon-o-sparkles')
                ->color('success')
                ->action(function () {
                    app(TaxonomyContentGenerator::class)->generateAndSave($this->record);
                    $this->fillForm();
                    Notification::make()->title('SEO content generated!')->success()->send();
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
