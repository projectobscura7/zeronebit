<?php

namespace App\Filament\Resources\ProductTierResource\Pages;

use App\Filament\Resources\ProductTierResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProductTiers extends ListRecords
{
    protected static string $resource = ProductTierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
