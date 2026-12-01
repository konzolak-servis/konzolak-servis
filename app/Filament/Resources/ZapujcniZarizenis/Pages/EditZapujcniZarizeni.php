<?php

namespace App\Filament\Resources\ZapujcniZarizenis\Pages;

use App\Filament\Resources\ZapujcniZarizenis\ZapujcniZarizeniResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditZapujcniZarizeni extends EditRecord
{
    protected static string $resource = ZapujcniZarizeniResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('stitek_png')->label('Stáhnout štítek')->icon('heroicon-o-tag')->color('primary')
                ->url(fn () => $this->record->stitekPngUrl()),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return ZapujcniZarizeniResource::getUrl('index');
    }
}
