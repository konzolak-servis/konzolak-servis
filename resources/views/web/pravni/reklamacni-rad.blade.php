@extends('web.layout')
@section('title', 'Reklamační řád a podmínky opravy | ' . ($firma->nazev ?? 'Konzolák Zlín'))
@section('robots', 'noindex,follow')

@php($adresa = trim($firma->ulice . ', ' . trim(($firma->psc ?? '') . ' ' . ($firma->mesto ?? '')), ', '))

@section('body')
<section class="section">
    <div class="wrap prose">
        <h1>Reklamační řád a podmínky opravy</h1>

        <h2>1. Úvod</h2>
        <p>Servis provozuje {{ \App\Support\Web::provozovatel() }}@if($adresa), {{ $adresa }}@endif.
            Oprava, čištění nebo úprava zařízení se řídí smlouvou o dílo podle § 2586 a následujících
            občanského zákoníku. Odesláním poptávky přes web smlouva nevzniká; vzniká až dohodou o opravě.</p>

        <h2>2. Cena a její odsouhlasení</h2>
        <p>Ceny uvedené v ceníku jsou orientační. Přesnou cenu sdělím po diagnostice a opravu provedu až po
            odsouhlasení zákazníkem. Je-li oprava provedena, diagnostika se neúčtuje; odmítne-li zákazník opravu,
            účtuje se diagnostika podle ceníku.</p>
        <p>Objeví-li se během opravy další závada nebo je nutné použít další díly, budu zákazníka
            předem kontaktovat. Bez jeho souhlasu nebude cena navýšena.</p>
        <p>Požaduje-li zákazník vrátit vyměněné díly, oznámí to nejpozději při odsouhlasení opravy.
            Jinak je servis ekologicky zlikviduje nebo dále využije.</p>

        <h2>3. Práva z vadného plnění</h2>
        <p><strong>Spotřebitel</strong> může vytknout vadu provedené opravy, která se projeví do 24 měsíců od převzetí
            opravené věci. Kratší doba, nejméně však 12 měsíců, platí jen tehdy, pokud si ji u opravy použitého zařízení
            se zákazníkem předem výslovně ujednáme. Projeví-li se vada do jednoho roku od převzetí, má se za to, že existovala
            již při převzetí, ledaže to povaha věci nebo vady vylučuje.</p>
        <p>Je-li oprava vadná, může spotřebitel požadovat bezplatné odstranění vady. Přiměřenou slevu může požadovat nebo
            od smlouvy odstoupit zejména tehdy, pokud vadu neodstraním v přiměřené době, odstranění odmítnu,
            vada se projeví opakovaně nebo je podstatným porušením smlouvy.</p>
        <p><strong>Podnikatel</strong> uplatní vady bez zbytečného odkladu po jejich zjištění, nejpozději do 3 měsíců
            od převzetí, je-li tato lhůta ve smlouvě ujednána.</p>
        <p>Práva z vadného plnění se vztahují na provedenou práci i použité díly. Nevztahují se na:</p>
        <ul>
            <li>nové závady, které s provedenou opravou nesouvisejí,</li>
            <li>poškození, které vzniklo po převzetí zařízení zákazníkem,</li>
            <li>běžné opotřebení,</li>
            <li>vady, na které byl zákazník předem upozorněn a s opravou přesto souhlasil.</li>
        </ul>

        <h2>4. Uplatnění reklamace</h2>
        <p>Reklamaci uplatněte bez zbytečného odkladu po zjištění vady osobně, poštou
            nebo na @if($firma->email){{ $firma->email }}@endif. Uveďte číslo zakázky a popis vady.
            Vystavím vám písemné potvrzení s datem uplatnění, popisem vady, požadovaným způsobem vyřízení
            a vašimi kontaktními údaji.</p>
        <p>Reklamaci spotřebitele vyřídím včetně odstranění vady nejpozději do 30 dnů od uplatnění, pokud se
            nedohodneme na delší lhůtě. Marným uplynutím lhůty může spotřebitel od smlouvy odstoupit nebo požadovat
            přiměřenou slevu. O vyřízení vystavím potvrzení. Účelně vynaložené náklady na uplatnění oprávněné reklamace
            (např. poštovné) uhradím.</p>

        <h2>5. Data v zařízení</h2>
        <p>Před předáním zařízení si prosím zálohujte data. Některé opravy vyžadují aktualizaci firmwaru, přeinstalování
            systému nebo obnovení továrního nastavení; pokud je to předem zřejmé, upozorním vás. Za ztrátu dat, kterou
            při odborném postupu nelze vyloučit, servis neodpovídá. Tím není dotčena odpovědnost za škodu
            způsobenou úmyslně nebo z hrubé nedbalosti.</p>

        <h2>6. Vydání zařízení a zadržovací právo</h2>
        <p>Opravené zařízení vydám proti dokladu o převzetí. Pokud jej zákazník ztratil, vydám zařízení po ověření
            totožnosti. Do zaplacení splatné ceny opravy mohu zařízení zadržet podle § 1395 a následujících
            občanského zákoníku; o zadržení a jeho důvodu zákazníka vyrozumím.</p>

        <h2>7. Nevyzvednuté zařízení</h2>
        <p>Po dokončení opravy zákazníka vyzvu k převzetí. Nevyzvedne-li zařízení bez zbytečného odkladu, upozorním ho
            na zamýšlený prodej a poskytnu mu náhradní lhůtu k převzetí v délce nejméně jednoho měsíce. Po jejím marném
            uplynutí mohu zařízení vhodným způsobem prodat na účet zákazníka (§ 2609 občanského zákoníku). Z výtěžku
            uhradím cenu opravy a účelné náklady prodeje, zbytek náleží zákazníkovi.</p>

        <h2 id="odstoupeni">8. Odstoupení od smlouvy uzavřené na dálku</h2>
        <p>Sjednáme-li opravu na dálku (telefonicky, e-mailem, přes zprávy), může spotřebitel od smlouvy odstoupit bez udání
            důvodu <strong>do 14 dnů od jejího uzavření</strong>. Stačí odeslat oznámení v této lhůtě
            @if($firma->email)na {{ $firma->email }} nebo @endif poštou. Lze použít formulář níže, není to však povinné.</p>
        <ul>
            <li>S opravou začnu před uplynutím 14 dnů jen na výslovnou žádost zákazníka.</li>
            <li>Odstoupí-li zákazník po zahájení opravy, o které takto požádal, uhradí poměrnou část ceny za práci provedenou
                do odstoupení.</li>
            <li>Je-li oprava na jeho výslovnou žádost dokončena ve lhůtě a byl-li předem poučen, že tím právo
                na odstoupení zaniká, od smlouvy již odstoupit nemůže (§ 1837 občanského zákoníku).</li>
            <li>Přijaté platby, na které mi po odstoupení nevznikl nárok, vrátím do 14 dnů od odstoupení stejným způsobem,
                jakým jsem je přijal, nedohodneme-li se jinak.</li>
        </ul>

        <h3>Vzorový formulář pro odstoupení od smlouvy</h3>
        <div class="card">
            <p>Adresát: {{ \App\Support\Web::provozovatel() }}@if($adresa), {{ $adresa }}@endif@if($firma->email), {{ $firma->email }}@endif</p>
            <p>Oznamuji, že tímto odstupuji od smlouvy o poskytnutí této služby: ………………………………</p>
            <p>Číslo zakázky a datum uzavření smlouvy: ………………………………</p>
            <p>Jméno a příjmení: ………………………………</p>
            <p>Adresa: ………………………………</p>
            <p>Číslo účtu pro vrácení platby (nepovinné): ………………………………</p>
            <p>Datum a podpis (podpis jen v listinné podobě): ………………………………</p>
        </div>

        <h2>9. Mimosoudní řešení sporů</h2>
        <p>Nepodaří-li se nám spor vyřešit přímo, může se spotřebitel obrátit na Českou obchodní inspekci, oddělení ADR,
            Gorazdova 1969/24, 120 00 Praha 2, e-mail adr@coi.gov.cz,
            <a href="https://adr.coi.gov.cz" rel="noopener">adr.coi.gov.cz</a>.</p>

        <p class="note">Účinnost od {{ \App\Support\Web::PRAVNI_UCINNOST }}.</p>
    </div>
</section>
@endsection
