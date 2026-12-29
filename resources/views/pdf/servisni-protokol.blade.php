<!DOCTYPE html>
<html lang="cs">
<head><meta charset="utf-8">@include('pdf.partials.styl')</head>
<body>
@include('pdf.partials.hlavicka', ['nadpis' => 'Servisní protokol', 'cislo' => $z->cislo])

@if ($z->reklamace_k_id && $z->reklamaceK)
    <div class="upozorneni" style="margin-top:0">
        <b>Reklamace</b> původní zakázky {{ $z->reklamaceK->cislo }}.
    </div>
@endif

@include('pdf.partials.zarizeni')

@if ($z->zapujckaText())
    <div class="muted" style="margin-top:-1mm;margin-bottom:2mm;font-size:8pt">
        Zapůjčeno po dobu opravy: <strong>{{ $z->zapujckaText() }}</strong> – {{ $z->zapujcka_vraceno ? 'vráceno' : 'vrátit při převzetí' }}.
    </div>
@endif

@if ($z->zarukaDo())
    <div class="muted" style="margin-top:-1mm;font-size:8pt">
        Záruka na provedenou opravu do <strong>{{ $z->zarukaDo()->format('d. m. Y') }}</strong>.
    </div>
@endif

@if (! $z->maVicZarizeni() || $z->zjistena_zavada)
    <div class="sekce">Zjištěná závada</div>
    <div class="box">{!! nl2br(e($z->zjistena_zavada ?: $z->popis_zavady ?: '—')) !!}</div>
@endif

@unless ($z->maVicZarizeni())
    <div class="sekce">Provedené práce</div>
    <div class="box">{!! nl2br(e($z->navrh_reseni_prace ?: '—')) !!}</div>
@endunless

{{-- ceny drž pohromadě: tabulka položek + celková částka se nikdy nerozdělí mezi stránky --}}
<div class="drz">
@php($poradiZarizeni = $z->maVicZarizeni() ? $z->vsechnaZarizeni()->pluck('id')->flip()->map(fn ($i) => $i + 1) : collect())
{{-- u více zařízení: položky seřazené podle zařízení (1, 2, 3…), společné na konec --}}
@php($radky = $z->polozky->where('uctovat', true)->sortBy(fn ($p) => [$poradiZarizeni[$p->zarizeni_id] ?? 999, $p->id]))
@if ($radky->count())
    <div class="sekce">Práce a účtované položky</div>
    <table class="items">
        <tr>
            <th style="width:52%">Popis</th>
            <th class="num" style="width:14%">Množství</th>
            <th class="num" style="width:17%">Cena/ks</th>
            <th class="num" style="width:17%">Celkem</th>
        </tr>
        @foreach ($radky as $p)
            <tr>
                <td>{{ $p->nazev }}@if ($p->zarizeni_id && isset($poradiZarizeni[$p->zarizeni_id]) && $p->zarizeni)<br><span style="font-size:7pt;color:#666"><b>Zařízení {{ $poradiZarizeni[$p->zarizeni_id] }}</b> – {{ $p->zarizeni->oznaceni }}</span>@endif</td>
                <td class="num">{{ rtrim(rtrim(number_format($p->mnozstvi, 3, ',', ' '), '0'), ',') }}</td>
                <td class="num">{{ number_format($p->cena_ks, 0, ',', ' ') }} Kč</td>
                <td class="num">{{ number_format($p->cena_celkem, 0, ',', ' ') }} Kč</td>
            </tr>
        @endforeach
    </table>
@endif

<table class="totalbar">
    <tr>
        <td class="tlabel" style="vertical-align:bottom">
            @if (! empty($qrPlatba))
                <table><tr>
                    <td style="width:32mm"><img src="{{ $qrPlatba }}" style="width:{{ empty($uspora) ? 30 : 23 }}mm;height:{{ empty($uspora) ? 30 : 23 }}mm"></td>
                    <td style="vertical-align:middle;font-size:7.5pt;color:#374151">
                        <strong>QR Platba</strong> – naskenujte<br>v bankovní aplikaci.
                    </td>
                </tr></table>
            @elseif ($z->jeDobirka())
                <div style="font-size:11pt;font-weight:bold;color:#0F2038">Hrazeno dobírkou</div>
                <div style="font-size:8.5pt;color:#374151;margin-top:1mm">Částku uhradíte dopravci při převzetí zásilky.<br>Není třeba nic platit předem.</div>
            @elseif ($z->zpusob_uhrady === 'hotove' && $z->doplatek() > 0)
                <strong>Platba hotově</strong> {{ $z->zpusob_vydani === 'odeslani' ? 'dobírkou' : 'při vyzvednutí' }}.
            @endif
            @if ($z->zaloha > 0 || $z->cena_dopravy > 0 || $z->slevaCastka() > 0)
                <div style="margin-top:1mm;font-size:8pt;color:#374151">
                    Cena celkem {{ number_format($z->cena_celkem, 0, ',', ' ') }} Kč
                    @if ($z->slevaCastka() > 0)
                        &nbsp;−&nbsp; {{ mb_strtolower(mb_substr($z->slevaPopis(), 0, 1)) . mb_substr($z->slevaPopis(), 1) }} ({{ number_format($z->slevaCastka(), 0, ',', ' ') }} Kč){{ $z->sleva_kod ? ', ' . $z->sleva_kod : '' }}
                    @endif
                    @if ($z->cena_dopravy > 0)
                        &nbsp;+&nbsp; doprava {{ number_format($z->cena_dopravy, 0, ',', ' ') }} Kč
                    @endif
                    @if ($z->zaloha > 0)
                        &nbsp;−&nbsp; přijatá záloha {{ number_format($z->zaloha, 0, ',', ' ') }} Kč
                    @endif
                </div>
            @endif
            @if ($z->zpusob_vydani === 'odeslani' && ($z->dopravce || $z->sledovaci_cislo))
                <div style="margin-top:1mm;font-size:8pt;color:#374151">
                    Odesláno{{ $z->dopravce ? ' přes ' . $z->dopravce : '' }}
                    {{ $z->sledovaci_cislo ? '· sledovací č. ' . $z->sledovaci_cislo : '' }}
                </div>
            @endif
        </td>
        <td class="tsum">
            {{ number_format($z->doplatek(), 0, ',', ' ') }} Kč
            <div style="font-size:6.5pt;font-weight:normal;color:#9ca3af">{{ $z->jeDobirka() ? 'DOBÍRKA' : 'K ÚHRADĚ' }}</div>
        </td>
    </tr>
</table>
</div>

@if ($z->poznamka && $z->poznamka !== 'UKÁZKA')
    <div class="sekce">Poznámka</div>
    <div class="box">{!! nl2br(e($z->poznamka)) !!}</div>
@endif

@if ($firma->pravni_text_protokol)
    <div class="pravni">{{ $firma->pravni_text_protokol }}</div>
@endif

@include('pdf.partials.paticka', [
    'podpisL' => 'Za servis (razítko a podpis)',
    'podpisR' => 'Převzal dne' . str_repeat('&nbsp;', 16) . 'podpis',
    'doklad' => 'Servisní protokol ' . $z->cislo,
    'gdpr' => true,
])

@include('pdf.partials.konec')
</body>
</html>
