<?php

namespace App\Filament\Resources\ProductTierResource\Pages;

use App\Filament\Resources\ProductTierResource;
use App\Services\Ai\TaxonomyContentGenerator;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProductTier extends EditRecord
{
    protected static string $resource = ProductTierResource::class;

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
