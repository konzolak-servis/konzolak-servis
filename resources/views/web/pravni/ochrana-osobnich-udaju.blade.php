@extends('web.layout')
@section('title', 'Ochrana osobních údajů | ' . ($firma->nazev ?? 'Konzolák Zlín'))
@section('robots', 'noindex,follow')

@section('body')
<section class="section">
    <div class="wrap prose">
        <h1>Zásady zpracování osobních údajů</h1>

        <h2>1. Správce</h2>
        <p>{{ \App\Support\Web::provozovatel() }},
            @if($firma->ulice){{ $firma->ulice }}, {{ trim(($firma->psc ?? '').' '.($firma->mesto ?? '')) }}, @endif
            @if($firma->email)e-mail {{ $firma->email }}@endif@if($firma->telefon), tel. {{ $firma->telefon }}@endif.</p>

        <h2>2. Jaké údaje zpracovávám</h2>
        <ul>
            <li><strong>Poptávka a oprava:</strong> jméno a příjmení, e-mail, telefon, případně adresa, popis závady,
                typ, stav a výrobní číslo zařízení, cena opravy.</li>
            <li><strong>Výkup zařízení:</strong> jméno a příjmení, adresa, rodné číslo nebo datum narození, místo narození, pohlaví,
                státní občanství, údaje o dokladu totožnosti (druh, číslo, kdo ho vydal a platnost), kontakt, údaje o zařízení včetně výrobního čísla a kupní cena; při výkupu na dálku také číslo účtu, inzerát
                a naše komunikace.</li>
            <li><strong>Zápůjčka:</strong> jméno a příjmení, adresa, datum narození, kontakt, číslo dokladu totožnosti,
                údaje o zapůjčeném zařízení, kauci a vyúčtování, případně fotografie stavu zařízení.</li>
            <li><strong>Komunikace:</strong> obsah e-mailů a zpráv, které mi zašlete.</li>
            <li><strong>Návštěva webu:</strong> pro počítadlo návštěv se ukládá otisk (hash) vypočtený z IP adresy, prohlížeče
                a data, dále vstupní stránka a web, ze kterého jste přišli. Samotná IP adresa se do počítadla neukládá.</li>
        </ul>
        <p>Doklad totožnosti pouze zkontroluji a potřebné údaje opíšu, jeho kopii nepořizuji.</p>

        <h2>3. Účel a právní základ</h2>
        <ul>
            <li>vyřízení poptávky, provedení opravy, výkup a zápůjčka – jednání o smlouvě a její plnění
                (čl. 6 odst. 1 písm. b GDPR),</li>
            <li>zjištění totožnosti prodávajícího a evidence vykoupeného zboží – povinnost podle § 31 odst. 4
                živnostenského zákona (čl. 6 odst. 1 písm. c),</li>
            <li>vedení účetnictví, plnění daňových povinností a vyřízení reklamací – zákonná povinnost
                (čl. 6 odst. 1 písm. c),</li>
            <li>ochrana právních nároků, ochrana zapůjčeného zařízení, zabezpečení webu a počítadlo návštěv
                – oprávněný zájem (čl. 6 odst. 1 písm. f).</li>
        </ul>
        <p>Údaje označené ve formuláři hvězdičkou potřebuji k vyřízení poptávky. Bez zjištění totožnosti nemohu
            zařízení vykoupit ani půjčit.</p>

        <h2>4. Doba uchování</h2>
        <ul>
            <li>účetní a daňové doklady: po dobu stanovenou právními předpisy, nejdéle 10 let,</li>
            <li>údaje o zakázce, výkupu a zápůjčce: po dobu trvání smlouvy a následně po dobu, kdy lze uplatnit práva
                z vad a jiné nároky (zpravidla 3 roky), nestanoví-li zákon dobu delší,</li>
            <li>poptávky, které nevedly k zakázce: nejvýše 12 měsíců.</li>
        </ul>

        <h2>5. Příjemci a předávání mimo EU</h2>
        <ul>
            <li>účetní nebo daňový poradce,</li>
            <li>přepravce při zaslání zařízení,</li>
            <li>poskytovatel hostingu, Brevo (odesílání e-mailů), Cloudflare (příjem e-mailů a zálohy)
                a Anthropic (chat s AI asistentem),</li>
            <li>úřady a Policie ČR, pokud mi předání ukládá zákon.</li>
        </ul>
        <p>Společnosti Anthropic a Cloudflare sídlí v USA, údaje tedy mohou být zpracovány i mimo Evropskou unii. K předání
            dochází na základě standardních smluvních doložek schválených Evropskou komisí nebo rozhodnutí
            o odpovídající ochraně. Napíšete-li mi přes WhatsApp nebo Messenger, zpracovává vaše údaje také společnost Meta
            podle vlastních podmínek; kontaktovat mě můžete i telefonicky nebo e-mailem.</p>
        <p>Údaje neprodávám a nepoužívám je k automatizovanému rozhodování.</p>

        <h2>6. Vaše práva</h2>
        <p>Máte právo na přístup k údajům, jejich opravu nebo výmaz, omezení zpracování a přenositelnost.
            <strong>Proti zpracování na základě oprávněného zájmu můžete kdykoli vznést námitku.</strong>
            @if($firma->email)Žádost zašlete na {{ $firma->email }}, odpovím nejpozději do jednoho měsíce.@endif
            Máte také právo podat stížnost u Úřadu pro ochranu osobních údajů (uoou.gov.cz).</p>

        <h2>7. Chat s AI asistentem</h2>
        <p>Na webu je k dispozici chat s virtuálním asistentem (umělá inteligence). Text, který do něj napíšete,
            se odesílá k sestavení odpovědi společnosti Anthropic (USA). Obsah konverzace na svém serveru neukládám; po dobu
            návštěvy zůstává ve vašem prohlížeči. Odešlete-li prostřednictvím chatu poptávku, uložím údaje, které v ní
            uvedete, jako běžnou poptávku. Zjištění stavu zakázky přes chat vyžaduje stejné ověření jako formulář
            „Kontrola zakázky“. Do chatu prosím nezadávejte hesla, čísla karet ani jiné citlivé údaje.</p>

        <h2>8. Recenze</h2>
        <p>Na stránce Reference zobrazuji recenze veřejně zveřejněné na Facebooku včetně uvedeného jména. Pokud si
            nepřejete, aby zde vaše recenze byla, napište mi a odstraním ji.</p>

        <h2>9. Cookies</h2>
        <p>Web používá pouze technicky nezbytné cookies. Více na stránce
            <a href="{{ route('web.pravni', 'cookies') }}">Cookies</a>.</p>

        <p class="note">Účinnost od {{ \App\Support\Web::PRAVNI_UCINNOST }}.</p>
    </div>
</section>
@endsection
