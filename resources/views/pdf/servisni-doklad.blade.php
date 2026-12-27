<!DOCTYPE html>
<html lang="cs">
<head><meta charset="utf-8">@include('pdf.partials.styl')</head>
<body>
@include('pdf.partials.hlavicka', ['nadpis' => 'Doklad o převzetí zařízení', 'cislo' => $z->cislo])

<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:4mm">
    <tr>
        <td style="vertical-align:middle">
            <div class="muted">
                Potvrzení o převzetí zařízení do opravy.<br>
                <b>Tento doklad předložte při vyzvednutí.</b>
                @if (! empty($qr))
                    <br>Aktuální stav opravy zjistíte naskenováním QR kódu&nbsp;→
                @endif
            </div>
        </td>
        @if (! empty($qr))
            <td width="36mm" style="text-align:center; vertical-align:middle">
                <img src="{{ $qr }}" style="width:32mm; height:32mm">
                <div style="font-size:6pt; color:#6b7280; text-align:center; margin-top:.5mm; line-height:1.25">
                    Sledování stavu opravy<br>{{ $z->cislo }}
                </div>
            </td>
        @endif
    </tr>
</table>

@include('pdf.partials.zarizeni')

@unless ($z->maVicZarizeni())
    <div class="sekce">Popis závady (dle zákazníka)</div>
    <div class="box">{!! nl2br(e($z->popis_zavady ?: '—')) !!}</div>
@endunless

@if ($z->pozadovane_reseni && ! $z->maVicZarizeni())
    <div class="sekce">Požadované řešení</div>
    <div class="box">{!! nl2br(e($z->pozadovane_reseni)) !!}</div>
@endif

@if ($z->prislusenstvi)
    <div class="sekce">Předané příslušenství</div>
    <div class="box">{!! nl2br(e($z->prislusenstvi)) !!}</div>
@endif

@if ($z->zapujckaText())
    <div class="sekce">Zapůjčeno zákazníkovi po dobu opravy</div>
    <div class="box">{{ $z->zapujckaText() }}<br><span style="font-size:7.5pt;color:#666">Zapůjčené zařízení vraťte při vyzvednutí opravy.</span></div>
@endif

<table class="cols" style="margin-top:4mm">
    <tr>
        <td width="33%"><div class="label">Předpokládaná cena</div>
            <div class="val"><strong>{{ $z->predpokladana_cena ? number_format($z->predpokladana_cena, 0, ',', ' ') . ' Kč' : 'bude upřesněna' }}</strong></div></td>
        <td width="33%"><div class="label">Přijatá záloha</div>
            <div class="val"><strong>{{ number_format($z->zaloha, 0, ',', ' ') }} Kč</strong></div></td>
        <td width="34%"><div class="label">Stav zakázky</div>
            <div class="val">{{ $z->stav_nazev }}</div></td>
    </tr>
</table>

<div class="upozorneni">
    <b>Vyzvednutí:</b> Opravené zařízení bude vydáno proti tomuto dokladu, při jeho ztrátě po ověření totožnosti.
    Před předáním si zálohujte data.
    Nevyzvedne-li zákazník zařízení po výzvě, upozorní ho servis na zamýšlený prodej a poskytne mu náhradní lhůtu nejméně
    jeden měsíc; poté může zařízení prodat na jeho účet (§ 2609 obč. zák.).
</div>

@if ($firma->pravni_text_servisni_list)
    <div class="pravni">{{ $firma->pravni_text_servisni_list }}</div>
@endif

@include('pdf.partials.paticka', [
    'podpisL' => 'Převzal za servis',
    'podpisR' => 'Předal zákazník (podpis)',
    'doklad' => 'Doklad o převzetí ' . $z->cislo,
    'gdpr' => true,
])

@include('pdf.partials.konec')
</body>
</html>
