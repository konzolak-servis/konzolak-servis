<?php

namespace App\Filament\Resources\ZapujcniZarizenis;

use App\Filament\Resources\Zakazkas\ZakazkaResource;
use App\Filament\Resources\Zapujckas\ZapujckaResource;
use App\Filament\Resources\ZapujcniZarizenis\Pages\CreateZapujcniZarizeni;
use App\Filament\Resources\ZapujcniZarizenis\Pages\EditZapujcniZarizeni;
use App\Filament\Resources\ZapujcniZarizenis\Pages\ListZapujcniZarizenis;
use App\Models\Obchod;
use App\Models\Zapujcka;
use App\Models\ZapujcniTyp;
use App\Models\ZapujcniZarizeni;
use App\Support\Platformy;
use App\Support\Tisk;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ZapujcniZarizeniResource extends Resource
{
    protected static ?string $model = ZapujcniZarizeni::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Zápůjčky';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Zápůjční sklad';

    protected static ?string $modelLabel = 'zařízení k zápůjčce';

    protected static ?string $pluralModelLabel = 'Zařízení k zápůjčce';

    protected static ?string $recordTitleAttribute = 'nazev';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                Select::make('obchod_id')->label('Kus z bazaru')
                    ->columnSpanFull()
                    ->options(fn ($state) => Obchod::query()
                        ->where(fn ($q) => $q->where('prodano', false)->when($state, fn ($w) => $w->orWhere('id', $state)))
                        ->orderByDesc('datum')->get()
                        ->mapWithKeys(fn ($o) => [$o->id => $o->cislo.' · '.$o->nazev.($o->seriove_cislo ? ' · SN '.$o->seriove_cislo : '')])->all())
                    ->searchable()
                    ->live()
                    ->placeholder('není z bazaru')
                    ->helperText('Podle sériového čísla se spáruje samo. Kus z bazaru se tam pak vede jako „Na zápůjčním skladu".')
                    ->afterStateUpdated(function ($state, $set, $get) {
                        if (! $state || ! ($o = Obchod::find($state))) {
                            return;
                        }
                        foreach (['nazev' => $o->nazev, 'seriove_cislo' => $o->seriove_cislo,
                            'stav_popis' => $o->stav_popis ? Str::limit($o->stav_popis, 250, '') : null,
                            'hodnota' => $o->naklady_celkem ?: $o->cena] as $pole => $hodnota) {
                            if (blank($get($pole))) {
                                $set($pole, $hodnota);
                            }
                        }
                        // typ (ceník) podle názvu / modelu, případně platformy z bazaru
                        if (blank($get('typ_id')) && ($t = ZapujcniTyp::najdiPodleNazvu($o->nazev, Platformy::label($o->kategorie)))) {
                            $set('typ_id', $t->id);
                            self::vyplnZTypu($t, $set, $get);
                        }
                    }),
                Select::make('typ_id')->label('Typ zařízení (ceník)')
                    ->columnSpanFull()
                    ->options(fn () => ZapujcniTyp::orderBy('poradi')->orderBy('nazev')->get()
                        ->mapWithKeys(fn ($t) => [$t->id => $t->nazev.' – '.$t->tarifText()])->all())
                    ->searchable()
                    ->live()
                    ->placeholder('vyber typ – doplní ceny, kauci a příslušenství')
                    ->helperText('Ceník a výbava podle Zápůjčky → Typy a ceník. Hodnoty pak můžeš u zařízení upravit.')
                    ->afterStateUpdated(fn ($state, $set, $get) => ($t = ZapujcniTyp::find($state)) ? self::vyplnZTypu($t, $set, $get) : null),
                TextInput::make('nazev')->label('Zařízení')->required()->columnSpan(2)
                    ->placeholder('např. PS5 Slim digital, DualSense bílý'),
                TextInput::make('seriove_cislo')->label('Sériové číslo'),
                TextInput::make('prislusenstvi')->label('Příslušenství (zapůjčuje se s ním)')->columnSpan(2)
                    ->placeholder('napájecí kabel, HDMI, 1× ovladač'),
                Textarea::make('hry')->label('Nainstalované hry / PS Plus (profil Konzolák)')->rows(3)->columnSpanFull()
                    ->placeholder("PS Plus Extra (do 12/2027)\nEA Sports FC 25\nGran Turismo 7\nAstro Bot")
                    ->helperText('Každá hra na řádek. Vytiskne se v předávacím protokolu – zákazník je může hrát přes svůj profil.'),
                TextInput::make('stav_popis')->label('Aktuální stav')->placeholder('funkční, bez poškození')
                    ->helperText('Po vrácení zápůjčky se přepíše stavem při vrácení.'),
                TextInput::make('hodnota')->label('Hodnota')->numeric()->suffix('Kč')
                    ->helperText('Pro případ ztráty / poškození – uvádí se v protokolu.'),
                TextInput::make('kauce')->label('Doporučená kauce')->numeric()->suffix('Kč')
                    ->helperText('Předvyplní se do zápůjčky.'),
                TextInput::make('denni_sazba')->label('Cena za den (Po–Ne)')->numeric()->suffix('Kč / den'),
                TextInput::make('vikend_cely')->label('Celý víkend (Pá–Ne)')->numeric()->suffix('Kč')
                    ->helperText('Použije se, když zápůjčka obsahuje pátek až neděli a vyjde levněji než 3 dny.'),
                Toggle::make('aktivni')->label('K zapůjčení')->default(true)->inline(false)
                    ->helperText('Vypni u vyřazeného / prodaného zařízení.'),
                Textarea::make('poznamka')->label('Poznámka')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    /** Předvyplní ceník a kauci podle typu (vždy), hodnotu, příslušenství a název jen když jsou prázdné. */
    private static function vyplnZTypu(ZapujcniTyp $t, $set, $get): void
    {
        foreach (['denni_sazba', 'vikend_cely', 'kauce'] as $pole) {
            $set($pole, $t->{$pole});
        }
        foreach (['hodnota', 'prislusenstvi', 'nazev'] as $pole) {
            if (blank($get($pole))) {
                $set($pole, $pole === 'nazev' ? $t->nazev : $t->{$pole});
            }
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('typ.nazev')->label('Typ')->badge()->color('gray')->placeholder('—')->toggleable(),
                TextColumn::make('nazev')->label('Zařízení')->searchable(['nazev', 'seriove_cislo'])->sortable()->weight('medium')
                    ->description(fn (ZapujcniZarizeni $r) => trim('Z-'.str_pad($r->id, 3, '0', STR_PAD_LEFT)
                        .($r->seriove_cislo ? ' · SN '.$r->seriove_cislo : '')
                        .($r->puvodText() ? ' · z: '.$r->puvodText() : ''), ' ·') ?: null),
                TextColumn::make('dostupnost')->label('Dostupnost')->badge()
                    ->getStateUsing(fn (ZapujcniZarizeni $r) => ! $r->aktivni ? 'Vyřazeno'
                        : ($r->jeZapujcene() ? 'Zapůjčeno' : 'Volné'))
                    ->color(fn ($state) => match ($state) {
                        'Volné' => 'success',
                        'Zapůjčeno' => 'warning',
                        default => 'gray',
                    })
                    ->description(function (ZapujcniZarizeni $r) {
                        $p = $r->aktualniPolozka();
                        if (! $p) {
                            $zak = $r->aktualniZakazka();

                            return $zak ? 'u zakázky '.$zak->cislo.' · '.($zak->zakaznik?->nazev ?? '') : null;
                        }
                        $z = $p->zapujcka;

                        return $z->cislo.' · '.($z->zakaznik?->nazev ?? '').($z->vratit_do ? ' · do '.$z->vratit_do->format('d.m.') : '');
                    })
                    ->url(fn (ZapujcniZarizeni $r) => ($p = $r->aktualniPolozka())
                        ? ZapujckaResource::getUrl('edit', ['record' => $p->zapujcka_id])
                        : (($zak = $r->aktualniZakazka()) ? ZakazkaResource::getUrl('edit', ['record' => $zak]) : null)),
                TextColumn::make('prislusenstvi')->label('Příslušenství')->wrap()->toggleable(),
                TextColumn::make('stav_popis')->label('Stav')->wrap()->placeholder('—'),
                TextColumn::make('hodnota')->label('Hodnota')->money('CZK')->sortable()->toggleable(),
                TextColumn::make('kauce')->label('Kauce')->money('CZK')->placeholder('—'),
                TextColumn::make('denni_sazba')->label('Ceník')->placeholder('—')->toggleable()
                    ->formatStateUsing(fn ($state, ZapujcniZarizeni $record) => (new Zapujcka([
                        'denni_sazba' => $record->denni_sazba, 'vikend_sazba' => $record->vikend_sazba, 'vikend_cely' => $record->vikend_cely,
                    ]))->tarifText())->wrap(),
                TextColumn::make('polozky_count')->label('Zapůjčeno ×')->counts('polozky')->sortable()->toggleable(),
            ])
            ->filters([
                Filter::make('volne')->label('Jen volná')->toggle()
                    ->query(fn ($query) => $query->volne()),
                TernaryFilter::make('aktivni')->label('K zapůjčení')->default(true)
                    ->trueLabel('Ano')->falseLabel('Vyřazená')->placeholder('Vše'),
            ])
            ->defaultSort('nazev')
            ->recordActions([
                Action::make('zapujcit')->label('Zapůjčit')->icon('heroicon-o-arrow-right-circle')->color('primary')->button()
                    ->visible(fn (ZapujcniZarizeni $r) => $r->aktivni && ! $r->jeZapujcene())
                    ->url(fn (ZapujcniZarizeni $r) => ZapujckaResource::getUrl('create', ['zarizeni' => $r->id])),
                EditAction::make(),
                Action::make('prevest_zpet')
                    ->label(fn (ZapujcniZarizeni $r) => $r->sklad_polozka_id ? 'Vrátit na sklad' : 'Vrátit do bazaru')
                    ->icon('heroicon-o-arrow-uturn-left')->color('gray')
                    ->visible(fn (ZapujcniZarizeni $r) => $r->aktivni && ($r->sklad_polozka_id || $r->obchod_id) && ! $r->jeZapujcene())
                    ->requiresConfirmation()
                    ->modalDescription(fn (ZapujcniZarizeni $r) => $r->sklad_polozka_id
                        ? 'Kus se vrátí na sklad (+1 ks u „'.$r->skladPolozka?->nazev.'") a zmizí ze zápůjčního skladu.'
                        : 'Kus bude v bazaru znovu „Skladem" k prodeji a přestane se nabízet k zápůjčce.')
                    ->action(function (ZapujcniZarizeni $r) {
                        try {
                            $r->prevestZpet();
                            Notification::make()->success()->title('Převedeno zpět')->send();
                        } catch (\RuntimeException $e) {
                            Notification::make()->warning()->title($e->getMessage())->send();
                        }
                    }),
                Action::make('stitek_png')->label('Štítek')->icon('heroicon-o-tag')->color('primary')->button()
                    ->tooltip('Stáhnout identifikační štítek 50×30 mm (PNG)')
                    ->url(fn (ZapujcniZarizeni $r) => $r->stitekPngUrl()),
            ])
            ->toolbarActions([
                BulkAction::make('stitky')->label('Stáhnout štítky vybraných')->icon('heroicon-o-tag')
                    ->action(fn ($records, $livewire) => $livewire->js(Tisk::jsStahnout(
                        $records->map(fn ($r) => $r->stitekPngUrl())->all())))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListZapujcniZarizenis::route('/'),
            'create' => CreateZapujcniZarizeni::route('/create'),
            'edit' => EditZapujcniZarizeni::route('/{record}/edit'),
        ];
    }
}
