<?php

namespace App\Support;

use App\Models\Zakazka;
use App\Models\Zakaznik;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Společná logika veřejného zjišťování stavu zakázky (web, QR stránka i chatbot). */
class StavZakazky
{
    /** [krok, nadpis, popis, tonalita] – texty pro zákazníka podle stavu zakázky. */
    public static function popis(Zakazka $zakazka): array
    {
        $odeslani = $zakazka->zpusob_vydani === 'odeslani';
        $jizOdeslano = $odeslani && $zakazka->odeslano_datum;

        return match (true) {
            $zakazka->stav === 'prijato' => [0, 'Přijato do servisu', 'Zařízení máme převzaté, brzy se do něj podíváme.', 'info'],
            $zakazka->stav === 'diagnostika' => [1, 'Probíhá diagnostika', 'Zjišťujeme závadu a rozsah opravy.', 'info'],
            $zakazka->stav === 'ceka_na_dil' => [2, 'Čeká na náhradní díl', 'Máme objednaný díl, po dodání pokračujeme v opravě.', 'wait'],
            $zakazka->stav === 'hotovo' && $jizOdeslano => [4, 'Odesláno zpět', 'Zařízení je na cestě k vám – sledovací číslo najdete níže.', 'ok'],
            $zakazka->stav === 'hotovo' && $odeslani => [3, 'Hotovo – připravujeme k odeslání', 'Oprava je dokončená, brzy zařízení odešleme zpět.', 'ok'],
            $zakazka->stav === 'hotovo' => [3, 'Hotovo – připraveno k vyzvednutí', 'Oprava je dokončená, zařízení si můžete vyzvednout.', 'ok'],
            $zakazka->stav === 'vydano' && $odeslani => [4, 'Odesláno', 'Zakázka byla uzavřena a zařízení odesláno zpět.', 'done'],
            $zakazka->stav === 'vydano' => [4, 'Vyzvednuto', 'Zakázka byla uzavřena a zařízení předáno.', 'done'],
            $zakazka->stav === 'nerentabilni' => [1, 'Oprava nerentabilní', 'Oprava se nevyplatí. Ozveme se s dalším postupem.', 'stop'],
            $zakazka->stav === 'storno' => [0, 'Zakázka stornována', 'Zakázka byla zrušena.', 'stop'],
            default => [0, 'Přijato do servisu', '', 'info'],
        };
    }

    /** Neúspěšné pokusy na jedno číslo zakázky za hodinu, bez ohledu na IP adresu. */
    private const MAX_NEUSPECHU = 10;

    /** Bylo na dané číslo zakázky příliš mnoho neúspěšných pokusů o ověření? */
    public static function prilisPokusu(string $cislo): bool
    {
        return RateLimiter::tooManyAttempts(self::klicPokusu($cislo), self::MAX_NEUSPECHU);
    }

    /**
     * Najde zakázku podle čísla a ověřovacího údaje. Údaj musí souhlasit celý (příjmení nebo celé jméno,
     * název firmy, e-mail, telefon) – část jména nestačí, jinak by šel uhodnout.
     * Vrací null, pokud zakázka neexistuje nebo údaj nesedí.
     */
    public static function najdi(string $cislo, string $overeni): ?Zakazka
    {
        $zakazka = Zakazka::query()->where('cislo', self::normalizujCislo($cislo))
            ->with(['zakaznik', 'zarizeni', 'dalsiZarizeni'])->first();

        if ($zakazka?->zakaznik && self::udajSedi($zakazka->zakaznik, $overeni)) {
            return $zakazka;
        }

        RateLimiter::hit(self::klicPokusu($cislo), 3600);

        return null;
    }

    private static function udajSedi(Zakaznik $zakaznik, string $overeni): bool
    {
        $norm = fn (?string $text): string => Str::squish(Str::lower(Str::ascii((string) $text)));
        $telefon = fn (?string $text): string => substr(preg_replace('/\D+/', '', (string) $text), -9);

        $vstup = $norm($overeni);
        if ($vstup === '') {
            return false;
        }

        // tituly (Ing., Ph.D.) do porovnání jména nepatří
        $slova = array_values(array_filter(
            preg_split('/[\s,]+/', $norm($zakaznik->jmeno)),
            fn (string $slovo): bool => $slovo !== '' && ! str_contains($slovo, '.'),
        ));
        $povolene = array_filter([
            implode(' ', $slova),
            implode(' ', array_reverse($slova)),
            end($slova) ?: '',
            $norm($zakaznik->firma_nazev),
            $norm($zakaznik->email),
        ]);

        return in_array($vstup, $povolene, true)
            || (strlen($telefon($overeni)) === 9 && $telefon($overeni) === $telefon($zakaznik->telefon));
    }

    private static function normalizujCislo(string $cislo): string
    {
        $cislo = strtoupper(trim($cislo));

        return preg_match('/^\d{4}-\d+$/', $cislo) ? 'SL-'.$cislo : $cislo;
    }

    private static function klicPokusu(string $cislo): string
    {
        return 'kontrola-cislo:'.self::normalizujCislo($cislo);
    }
}
