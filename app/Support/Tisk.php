<?php

namespace App\Support;

use App\Models\Faktura;
use App\Models\FakturaPolozka;
use App\Models\Firma;
use App\Models\Nabidka;
use App\Models\NabidkaPolozka;
use App\Models\Zakaznik;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Mpdf\Mpdf;

class Tisk
{
    /**
     * Vyrenderuje blade šablonu do PDF a vrátí ji k zobrazení v prohlížeči (k tisku).
     * $format: 'a4' (výchozí) nebo 'stitek' (malý štítek na zařízení 50 × 30 mm).
     */
    /**
     * JavaScript, který v prohlížeči postupně stáhne více souborů – každý zvlášť (např. PNG štítky do telefonu).
     *
     * @param  list<string>  $urls
     */
    public static function jsStahnout(array $urls): string
    {
        return '(async () => { for (const u of '.json_encode(array_values($urls)).') {'
            .' const a = document.createElement("a"); a.href = u; a.download = decodeURIComponent(u.split("?")[0].split("/").pop()); document.body.appendChild(a); a.click(); a.remove();'
            .' await new Promise(r => setTimeout(r, 900)); } })()';
    }

    public static function pdf(string $view, array $data, string $filename, string $format = 'a4'): Response
    {
        return self::odpoved(self::vykresli($view, $data, $filename, $format), $filename);
    }

    /**
     * Jako pdf(), ale když se A4 doklad nevejde na jednu stránku, zkusí úspornější vzhled (`$uspora` 1, pak 2).
     * Když nestačí ani ten, zůstane běžný vzhled na více stránkách.
     */
    public static function pdfNaStranku(string $view, array $data, string $filename): Response
    {
        $bezny = self::vykresli($view, $data, $filename);
        if ($bezny->page <= 1) {
            return self::odpoved($bezny, $filename);
        }

        foreach ([1, 2] as $uspora) {
            $uspornejsi = self::vykresli($view, ['uspora' => $uspora] + $data, $filename);
            if ($uspornejsi->page <= 1) {
                return self::odpoved($uspornejsi, $filename);
            }
        }

        return self::odpoved($bezny, $filename);
    }

    private static function odpoved(Mpdf $mpdf, string $filename): Response
    {
        return response($mpdf->Output($filename.'.pdf', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
        ]);
    }

    private static function vykresli(string $view, array $data, string $filename, string $format = 'a4'): Mpdf
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }

        $config = $format === 'stitek'
            ? [
                'format' => [50, 30],
                'margin_left' => 1.5, 'margin_right' => 1.5, 'margin_top' => 1.5, 'margin_bottom' => 1,
                'default_font_size' => 6,
                'autoPageBreak' => false, // dlouhý text se nesmí rozlít na 2. štítek
            ]
            : [
                'format' => 'A4',
                'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 16,
                'margin_bottom' => 18, 'margin_footer' => 8, 'setAutoTopMargin' => 'stretch', 'autoMarginPadding' => 4,
                'default_font_size' => 9.5,
            ];

        $mpdf = new Mpdf(array_merge([
            'mode' => 'utf-8',
            'default_font' => 'dejavusans',
            'tempDir' => $tmp,
        ], $config));

        $mpdf->SetTitle($filename);
        $mpdf->SetAuthor('Konzolák Zlín');
        // Černobílá varianta pro tisk (?cb=1) – dokument uložený/poslaný e-mailem zůstává barevný.
        $data['cb'] = $data['cb'] ?? request()->boolean('cb');
        // Patičku (podpisy + meta) si nastavuje každá A4 šablona přes <htmlpagefooter>.
        $mpdf->WriteHTML(view($view, $data)->render());

        return $mpdf;
    }

    /**
     * Spojí hotová PDF do jednoho souboru k tisku; každou stránku volitelně označí (např. „Výtisk pro zákazníka").
     *
     * @param  array<int, array{0: string, 1: ?string}>  $dokumenty  [obsah PDF, označení stránek]
     */
    public static function spojit(array $dokumenty, string $filename): Response
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }

        $mpdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'tempDir' => $tmp, 'default_font' => 'dejavusans',
            'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0, 'margin_header' => 0, 'margin_footer' => 0]);
        $mpdf->SetTitle($filename);
        $mpdf->SetAuthor('Konzolák Zlín');

        $soubory = [];
        try {
            foreach ($dokumenty as [$obsah, $oznaceni]) {
                $soubor = tempnam($tmp, 'spoj');
                file_put_contents($soubor, $obsah);
                $soubory[] = $soubor;

                $stran = $mpdf->setSourceFile($soubor);
                for ($i = 1; $i <= $stran; $i++) {
                    $mpdf->AddPage();
                    $mpdf->useTemplate($mpdf->importPage($i));
                    if ($oznaceni) {
                        // štítek v pravém horním rohu (v tmavém pruhu hlavičky)
                        $mpdf->SetFont('dejavusans', 'B', 7);
                        $mpdf->SetTextColor(232, 199, 124);
                        $mpdf->WriteText(150, 6, mb_strtoupper($oznaceni));
                    }
                }
            }
        } finally {
            foreach ($soubory as $s) {
                @unlink($s);
            }
        }

        return response($mpdf->Output($filename.'.pdf', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
        ]);
    }

    /** Náhled nabídky z rozpracovaného (neuloženého) formuláře. */
    public static function nahledNabidka(array $data): Response
    {
        $polozkyRaw = $data['polozky'] ?? [];
        $zakaznikId = $data['zakaznik_id'] ?? null;
        unset($data['polozky']);

        $n = (new Nabidka)->forceFill($data);
        $n->cislo = 'NÁHLED';
        $n->setRelation('zakaznik', $zakaznikId ? Zakaznik::find($zakaznikId) : null);

        $polozky = self::radky($polozkyRaw, NabidkaPolozka::class);
        $n->setRelation('polozky', $polozky);
        $n->celkem = $polozky->sum('cena_celkem');

        return self::pdf('pdf.nabidka', ['firma' => Firma::get(), 'n' => $n], 'Nahled-nabidky');
    }

    /** Náhled faktury z rozpracovaného formuláře. */
    public static function nahledFaktura(array $data): Response
    {
        $polozkyRaw = $data['polozky'] ?? [];
        $zakaznikId = $data['zakaznik_id'] ?? null;
        unset($data['polozky']);

        $f = (new Faktura)->forceFill($data);
        $f->cislo = 'NÁHLED';
        $f->variabilni_symbol = 'náhled';
        $f->setRelation('zakaznik', $zakaznikId ? Zakaznik::find($zakaznikId) : null);

        $polozky = self::radky($polozkyRaw, FakturaPolozka::class);
        $f->setRelation('polozky', $polozky);
        $f->celkem = $polozky->sum('cena_celkem');

        return self::pdf('pdf.faktura', [
            'firma' => Firma::get(),
            'f' => $f,
            'qrPlatba' => '',
        ], 'Nahled-faktury');
    }

    /** Pole řádků z repeateru → Eloquent kolekce modelů s dopočtenou cenou. */
    private static function radky(array $raw, string $model): Collection
    {
        $items = collect(array_values($raw))->map(function ($p) use ($model) {
            $m = (new $model)->forceFill(is_array($p) ? $p : (array) $p);
            $m->mnozstvi = (float) ($m->mnozstvi ?: 1);
            $m->cena = (float) ($m->cena ?: 0);
            $m->cena_celkem = round($m->mnozstvi * $m->cena, 2);

            return $m;
        })->all();

        return new Collection($items);
    }
}
