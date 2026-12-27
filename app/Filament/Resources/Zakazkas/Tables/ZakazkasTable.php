<?php

namespace App\Filament\Resources\Zakazkas\Tables;

use App\Filament\Resources\Zakazkas\ZakazkaResource;
use App\Models\Zakazka;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ZakazkasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('cislo')->label('Číslo')->searchable()->sortable(),
                TextColumn::make('zakaznik.jmeno')
                    ->label('Zákazník')
                    ->getStateUsing(fn ($record) => $record->zakaznik?->nazev)
                    ->searchable(['jmeno', 'firma_nazev']),
                TextColumn::make('zarizeni.oznaceni')->label('Zařízení')->state(fn ($record) => $record->zarizeniText())->searchable()->toggleable(),
                TextColumn::make('stav')
                    ->label('Stav')
                    ->badge()
                    ->formatStateUsing(fn ($state) => Zakazka::STAVY[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'prijato' => 'gray',
                        'diagnostika' => 'info',
                        'ceka_na_dil' => 'warning',
                        'hotovo' => 'success',
                        'vydano' => 'success',
                        'nerentabilni' => 'danger',
                        'storno' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('datum_prijeti')->label('Přijato')->date('d.m.Y')->sortable(),
                TextColumn::make('datum_vyrizeni')->label('Vyřízeno')->date('d.m.Y')->sortable()->toggleable(),
                TextColumn::make('reklamaceK.cislo')
                    ->label('Reklamace k')
                    ->badge()->color('danger')->icon('heroicon-o-arrow-uturn-left')
                    ->placeholder('—')
                    ->url(fn ($record) => $record->reklamace_k_id
                        ? ZakazkaResource::getUrl('edit', ['record' => $record->reklamace_k_id])
                        : null)
                    ->toggleable(),
                TextColumn::make('zaruka_do')
                    ->label('Záruka do')
                    ->state(fn (Zakazka $record) => $record->zarukaDo())
                    ->date('d.m.Y')
                    ->placeholder('—')
                    ->color(fn (Zakazka $record) => $record->vZaruce() ? 'success' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('dil_objednany')->label('Díl obj.')
                    ->boolean()
                    ->trueIcon('heroicon-o-truck')->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')->falseColor('gray')
                    ->tooltip(fn ($record) => $record->dil_info)
                    ->toggleable(),
                IconColumn::make('sken_dokladu')->label('Sken')
                    ->state(fn ($record) => filled($record->sken_dokladu))
                    ->boolean()
                    ->trueIcon('heroicon-o-paper-clip')->falseIcon('heroicon-o-minus')
                    ->trueColor('success')->falseColor('gray')
                    ->toggleable(),
                TextColumn::make('cena_celkem')->label('Cena')->money('CZK')->sortable(),
            ])
            ->filters([
                SelectFilter::make('stav')->label('Stav')->options(Zakazka::STAVY),
                TernaryFilter::make('dil_objednany')->label('Náhradní díl objednán'),
                TernaryFilter::make('reklamace')
                    ->label('Reklamace')
                    ->placeholder('Vše')
                    ->trueLabel('Jen reklamace')
                    ->falseLabel('Bez reklamací')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('reklamace_k_id'),
                        false: fn ($query) => $query->whereNull('reklamace_k_id'),
                        blank: fn ($query) => $query,
                    ),
                Filter::make('v_zaruce')
                    ->label('Jen v záruce')
                    ->toggle()
                    ->query(fn ($query) => $query
                        ->whereIn('stav', Zakazka::STAVY_ZAPLACENO)
                        ->whereNotNull('datum_vyrizeni')
                        ->whereRaw("DATE_ADD(COALESCE(datum_vydani, datum_vyrizeni), INTERVAL (CASE WHEN COALESCE(zaruka_mesice, 0) < 12 AND NOT EXISTS (SELECT 1 FROM zakaznici WHERE zakaznici.id = zakazky.zakaznik_id AND zakaznici.typ = 'firma') THEN 24 ELSE COALESCE(zaruka_mesice, 0) END) MONTH) >= CURDATE()")),
            ])
            ->defaultSort('datum_prijeti', 'desc')
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('servisni_doklad')
                        ->label('Doklad o převzetí (PDF)')
                        ->icon('heroicon-o-document-text')
                        ->url(fn ($record) => $record->tiskUrl('doklad'))
                        ->openUrlInNewTab(),
                    Action::make('servisni_protokol')
                        ->label('Servisní protokol (PDF)')
                        ->icon('heroicon-o-document-check')
                        ->url(fn ($record) => $record->tiskUrl('protokol'))
                        ->openUrlInNewTab(),
                ])->label('Tisk')->icon('heroicon-o-printer'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
