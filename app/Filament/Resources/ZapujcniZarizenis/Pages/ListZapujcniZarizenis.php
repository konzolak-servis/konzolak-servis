<?php

namespace App\Filament\Resources\ZapujcniZarizenis\Pages;

use App\Filament\Resources\ZapujcniZarizenis\ZapujcniZarizeniResource;
use App\Models\ZapujcniZarizeni;
use App\Support\Tisk;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListZapujcniZarizenis extends ListRecords
{
    protected static string $resource = ZapujcniZarizeniResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('stitky_vse')->label('Štítky všech zařízení')->icon('heroicon-o-tag')->color('gray')
                ->visible(fn () => ZapujcniZarizeni::where('aktivni', true)->exists())
                ->action(fn () => $this->js(Tisk::jsStahnout(
                    ZapujcniZarizeni::where('aktivni', true)->orderBy('nazev')->get()->map(fn ($r) => $r->stitekPngUrl())->all()))),
            CreateAction::make()->label('Přidat zařízení'),
        ];
    }
}
