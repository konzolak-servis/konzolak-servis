<!DOCTYPE html>
<html lang="cs">
<head><meta charset="utf-8">
<style>
    {{-- štítek 50 × 30 mm na kus z bazaru: vlevo údaje a cena, vpravo QR (odkaz na kus v administraci) --}}
    * { font-family: dejavusans, sans-serif; }
    body { margin: 0; color: #0F2038; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 0; }
    .typ { font-size: 6pt; font-weight: bold; color: #fff; background-color: #9a7420; padding: .4mm 1mm; letter-spacing: .03em; }
    .nazev { font-size: 7pt; font-weight: bold; line-height: 1.15; margin-top: .8mm; }
    .radek { font-size: 6pt; line-height: 1.2; margin-top: .4mm; }
    .cena { font-size: 10pt; font-weight: bold; margin-top: .8mm; }
    .qr { width: 23mm; text-align: center; vertical-align: top; }
    .qr img { width: 23mm; height: 23mm; }
    .firma { font-size: 7.5pt; font-weight: bold; color: #9a7420; text-align: center; margin-top: -.6mm; }
</style>
</head>
<body>
@foreach ($kusy as $s)
    @php($o = $s['o'])
    @if (! $loop->first)<pagebreak />@endif
    <table>
        <tr>
            <td style="vertical-align:top">
                <span class="typ">BAZAR {{ $o->cislo }}</span>
                <div class="nazev">{{ \Illuminate\Support\Str::limit($o->nazev, 60) }}</div>
                @if ($o->seriove_cislo)<div class="radek">SN&nbsp;{{ $o->seriove_cislo }}</div>@endif
                @if ($o->kategorie)<div class="radek">{{ \App\Support\Platformy::label($o->kategorie) }}</div>@endif
                @if ((float) $o->prodejni_cena > 0)
                    <div class="cena">{{ number_format((float) $o->prodejni_cena, 0, ',', ' ') }}&nbsp;Kč</div>
                @endif
            </td>
            <td class="qr">
                @if ($s['qr'])<img src="{{ $s['qr'] }}" alt="QR">@endif
                <div class="firma">Konzolák Zlín</div>
            </td>
        </tr>
    </table>
@endforeach
</body>
</html>
