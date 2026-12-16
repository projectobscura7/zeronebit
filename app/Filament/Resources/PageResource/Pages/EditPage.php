<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use App\Services\Ai\PageContentGenerator;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generateSeo')
                ->label('Generate SEO Content')
                ->icon('heroicon-o-sparkles')
                ->color('success')
                ->action(function () {
                    app(PageContentGenerator::class)->generateAndSave($this->record);
                    $this->fillForm();
                    Notification::make()->title('SEO meta generated!')->success()->send();
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
