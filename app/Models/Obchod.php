<?php

namespace App\Models;

use App\Support\Cisla;
use App\Support\Platformy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Obchod extends Model
{
    protected $table = 'obchody';

    protected $guarded = [];

    protected $casts = [
        'datum' => 'date',
        'cena' => 'decimal:2',
        'prodejni_cena' => 'decimal:2',
        'prodej_datum' => 'date',
        'prodano' => 'boolean',
        'protistrana_narozeni' => 'date',
        'protistrana_rodne_cislo' => 'encrypted',
        'protistrana_doklad_platnost' => 'date',
        'dukazy' => 'array',
        'prodej_na_dalku' => 'boolean',
        'vyrizeno' => 'boolean',
    ];

    /** Jednotný číselník platforem – viz App\Support\Platformy. */
    public const KATEGORIE = Platformy::HODNOTY;

    public const ZPUSOBY_UHRADY = ['hotove' => 'Hotově', 'ucet' => 'Na účet'];

    public const VYKUP_ZPUSOBY = ['osobne' => 'Osobně (občanka + podpis)', 'na_dalku' => 'Na dálku (Bazoš, Facebook…)'];

    public const INZERCE = ['Bazoš', 'Facebook Marketplace', 'Vinted', 'Aukro', 'Sbazar', 'jiné'];

    public function jeVykupNaDalku(): bool
    {
        return $this->vykup_zpusob === 'na_dalku';
    }

    protected static function booted(): void
    {
        static::creating(function (Obchod $o) {
            $o->datum ??= now()->toDateString();
            $o->typ ??= 'vykup';
            $o->cislo ??= $o->typ === 'vykup'
                ? Cisla::dalsi('vykup', 'VYK')
                : Cisla::dalsi('prodej', 'PRD');
        });

        // Výkup je hotová věc (peníze reálně vyplacené) hned při založení záznamu –
        // v UI není žádný samostatný krok „potvrzení"/vyřízení před tímhle okamžikem.
        static::created(fn (Obchod $o) => $o->zapisNakupDoDeniku());

        // Úprava záznamu (prodáno, cena, datum…) se vždy promítne do peněžního deníku –
        // dřív se prodej zapsal jen přes tlačítko, takže prodej uložený ve formuláři v deníku chyběl.
        static::saved(function (Obchod $o) {
            $o->synchronizujProdej();
            $o->synchronizujNakup();

            // prodaný kus už nejde zapůjčovat
            if ($o->prodano && $o->wasChanged('prodano')) {
                ZapujcniZarizeni::where('obchod_id', $o->id)->update(['aktivni' => false]);
            }
        });
    }

    /**
     * URL tisku PDF. Poslední část cesty je název souboru s číslem dokladu,
     * takže „Uložit jako" v prohlížeči nabídne správný název.
     */
    public function tiskUrl(array $query = []): string
    {
        return route('tisk.obchod', array_merge(
            ['obchod' => $this, 'soubor' => (($query['typ'] ?? null) === 'prodej' ? 'Doklad-o-prodeji-' : 'Doklad-o-vykupu-').$this->cislo.'.pdf'],
            $query,
        ));
    }

    /** URL štítku 50 × 30 mm (PNG ke stažení) – název souboru nese číslo a název kusu, aby se nepřepisovaly. */
    public function stitekPngUrl(): string
    {
        return route('tisk.bazar.stitek-png', [
            'obchod' => $this,
            'soubor' => 'Stitek-bazar-'.Str::slug($this->cislo.'-'.$this->nazev).'.png',
        ]);
    }

    /** Zařízení vedené na zápůjčním skladu (náhradní zařízení pro zákazníky). */
    public function zapujcniZarizeni(): HasOne
    {
        return $this->hasOne(ZapujcniZarizeni::class, 'obchod_id');
    }

    public function jeNaZapujcnimSkladu(): bool
    {
        return ! $this->prodano && $this->zapujcniZarizeni()->where('aktivni', true)->exists();
    }

    /** Zakázka opravy, v rámci které se kus prodal (platí se společně s ní). */
    public function zakazka(): BelongsTo
    {
        return $this->belongsTo(Zakazka::class, 'zakazka_id');
    }

    /** Prodáno v rámci zakázky – příjem je v zakázce, bazar ho do deníku nezapisuje (jinak by byl dvakrát). */
    public function prodanoVZakazce(): bool
    {
        return $this->prodano && $this->zakazka_id !== null;
    }

    /** Prodá kus v rámci zakázky: přidá ho jako položku zakázky (cena se platí s opravou) a označí jako prodaný. */
    public function prodatDoZakazky(Zakazka $zakazka, float $cena, int $zarukaMesice = 12): ZakazkaPolozka
    {
        $this->update([
            'prodano' => true,
            'prodejni_cena' => $cena,
            'prodej_datum' => now()->toDateString(),
            'prodej_komu' => $zakazka->zakaznik?->nazev,
            'prodej_kontakt' => $zakazka->zakaznik?->telefon,
            'prodej_zaruka_mesice' => $zarukaMesice,
            'prodej_platba' => null,
            'zakazka_id' => $zakazka->id,
            'vyrizeno' => true,
        ]);

        return $zakazka->polozky()->create([
            'typ' => 'material',
            'uctovat' => true,
            'obchod_id' => $this->id,
            'nazev' => $this->nazev.($this->seriove_cislo ? ' (SN '.$this->seriove_cislo.')' : '')
                .' – použité zboží z bazaru, odpovědnost za vady '.$zarukaMesice.' měs.',
            'mnozstvi' => 1,
            'cena_ks' => $cena,
            'naklad_interni' => $this->naklady_celkem,
        ]);
    }

    /** Zruší prodej v rámci zakázky (položka zakázky smazána) – kus je zase k prodeji. */
    public function zrusitProdejVZakazce(): void
    {
        $this->update([
            'prodano' => false,
            'prodejni_cena' => null,
            'prodej_datum' => null,
            'prodej_komu' => null,
            'prodej_kontakt' => null,
            'zakazka_id' => null,
        ]);
    }

    public function skladPolozka(): BelongsTo
    {
        return $this->belongsTo(SkladPolozka::class, 'sklad_polozka_id');
    }

    /** Díly a náklady vložené do zařízení (investice před prodejem). */
    public function naklady(): HasMany
    {
        return $this->hasMany(BazarNaklad::class, 'obchod_id');
    }

    public function getTypNazevAttribute(): string
    {
        return $this->typ === 'vykup' ? 'Výkup' : 'Prodej';
    }

    /** Součet nákladů na díly + ruční náklady vložené do zařízení. */
    public function getNakladyDiluAttribute(): float
    {
        return round((float) $this->naklady->sum(fn (BazarNaklad $n) => $n->cena_celkem), 2);
    }

    /** Celková investice = pořizovací cena + díly + náklady. */
    public function getNakladyCelkemAttribute(): float
    {
        return round((float) $this->cena + $this->naklady_dilu, 2);
    }

    /** Zisk po prodeji (null, dokud není prodáno). */
    public function getZiskAttribute(): ?float
    {
        return $this->prodano
            ? round((float) $this->prodejni_cena - $this->naklady_celkem, 2)
            : null;
    }

    /**
     * „Vyřídit" výkup – potvrdí záznam (kvůli dokladu o výkupu) a zapíše výdaj
     * do peněžního deníku, ať je vidět reálný pohyb peněz. Bazar dál NEzapisuje
     * do dílenského skladu (jde o samostatnou bazarovou evidenci).
     */
    public function vyridit(): void
    {
        if (! $this->vyrizeno) {
            $this->update(['vyrizeno' => true]);
        }
        $this->zapisNakupDoDeniku();
    }

    /** Prodej zařízení – zapíše prodejní cenu, datum a příjem do peněžního deníku. */
    public function prodat(float $cena, ?string $datum = null, ?string $komu = null, array $dalsi = []): void
    {
        $this->update(array_merge([
            'prodano' => true,
            'prodejni_cena' => $cena,
            'prodej_datum' => $datum ?: now()->toDateString(),
            'prodej_komu' => $komu,
            'vyrizeno' => true,
        ], array_intersect_key($dalsi, array_flip(['prodej_na_dalku', 'prodej_zaruka_mesice', 'prodej_kontakt', 'prodej_platba']))));
        $this->zapisProdejDoDeniku();
    }

    /**
     * Zapíše výdaj za výkup do peněžního deníku (kategorie „Bazar"), pokud tam
     * ještě není. Bezpečné volat opakovaně – nikdy nevytvoří duplicitní záznam.
     * Vrací true, pokud právě něco nově zapsal.
     */
    public function zapisNakupDoDeniku(): bool
    {
        if ((float) $this->cena <= 0) {
            return false;
        }

        if (PenezniDenik::where('zdroj', 'obchod')->where('zdroj_id', $this->id)
            ->where('typ', 'vydej')->exists()) {
            return false;
        }

        PenezniDenik::create([
            'datum' => $this->datum?->toDateString() ?? now()->toDateString(),
            'typ' => 'vydej',
            'popis' => 'Bazar – výkup '.$this->cislo.($this->nazev ? ' – '.$this->nazev : ''),
            'castka' => (float) $this->cena,
            'kategorie' => 'Bazar',
            'zpusob' => $this->zpusob_uhrady,
            'zdroj' => 'obchod',
            'zdroj_id' => $this->id,
        ]);

        return true;
    }

    /**
     * Zapíše příjem z prodeje do peněžního deníku (kategorie „Bazar"), pokud tam
     * ještě není. Bezpečné volat opakovaně – nikdy nevytvoří duplicitní záznam.
     * Vrací true, pokud právě něco nově zapsal.
     *
     * POZOR: náklady na vložené díly (naklady_dilu) se sem NEzapisují zvlášť –
     * díl ze skladu se do deníku propsal už při jeho nákupu do skladu, ručně
     * přidaný náklad zatím nikam propsaný není (řeší se jinde, případ od případu).
     */
    public function zapisProdejDoDeniku(): bool
    {
        if (! $this->prodano || (float) $this->prodejni_cena <= 0 || $this->prodanoVZakazce()) {
            return false;
        }

        if (PenezniDenik::where('zdroj', 'obchod')->where('zdroj_id', $this->id)
            ->where('typ', 'prijem')->exists()) {
            return false;
        }

        PenezniDenik::create([
            'datum' => $this->prodej_datum?->toDateString() ?? now()->toDateString(),
            'typ' => 'prijem',
            'popis' => 'Bazar – prodej '.$this->cislo.($this->nazev ? ' – '.$this->nazev : '')
                .($this->prodej_komu ? ' ('.$this->prodej_komu.')' : ''),
            'castka' => (float) $this->prodejni_cena,
            'kategorie' => 'Bazar',
            'zdroj' => 'obchod',
            'zdroj_id' => $this->id,
        ]);

        return true;
    }

    /** Příjem z prodeje v deníku = přesně jeden záznam, který odpovídá aktuálním údajům (nebo žádný, není-li prodáno). */
    public function synchronizujProdej(): void
    {
        $klic = ['zdroj' => 'obchod', 'zdroj_id' => $this->id, 'typ' => 'prijem'];

        if ($this->prodano && (float) $this->prodejni_cena > 0 && ! $this->prodanoVZakazce()) {
            PenezniDenik::updateOrCreate($klic, [
                'datum' => $this->prodej_datum?->toDateString() ?? now()->toDateString(),
                'popis' => 'Bazar – prodej '.$this->cislo.($this->nazev ? ' – '.$this->nazev : '')
                    .($this->prodej_komu ? ' ('.$this->prodej_komu.')' : ''),
                'castka' => (float) $this->prodejni_cena,
                'kategorie' => 'Bazar',
                'zpusob' => $this->prodej_platba === 'hotove' ? 'hotove' : 'ucet',
                'eet_na_miste' => $this->prodej_platba === 'qr_na_miste',
            ]);
        } else {
            PenezniDenik::where($klic)->delete();
        }
    }

    /** Výdaj za výkup v deníku odpovídá aktuální ceně a datu výkupu (doplní se, chybí-li; smaže se při nulové ceně). */
    public function synchronizujNakup(): void
    {
        $klic = ['zdroj' => 'obchod', 'zdroj_id' => $this->id, 'typ' => 'vydej'];

        if ((float) $this->cena > 0) {
            $existujici = PenezniDenik::where($klic)->first();
            if ($existujici) {
                $existujici->update([
                    'castka' => (float) $this->cena,
                    'datum' => $this->datum?->toDateString() ?? $existujici->datum,
                ]);
            } else {
                $this->zapisNakupDoDeniku();
            }
        } else {
            PenezniDenik::where($klic)->delete();
        }
    }
}
