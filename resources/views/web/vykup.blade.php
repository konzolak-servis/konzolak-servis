@extends('web.layout')
@section('title', 'Výkup herních konzolí a zařízení | ' . ($firma->nazev ?? 'Konzolák Zlín'))
@section('desc', 'Vykoupíme herní konzole, ovladače, příslušenství a počítače – funkční i nefunkční. Nezávazné ocenění online.')

@section('body')
<section class="hero">
    <div class="wrap hero__in">
        <h1>Výkup zařízení</h1>
        <p>Máte doma konzoli, ovladač nebo počítač, který nepoužíváte? Ozvěte se – nezávazně ocením, funkční i nefunkční kusy.</p>
    </div>
</section>

<section class="section">
    <div class="wrap grid grid--2" style="align-items:start">
        <div>
            <h2>Co vykupuji</h2>
            <ul class="prose">
                <li>Herní konzole PlayStation, Xbox a Nintendo – funkční i vadné.</li>
                <li>Ovladače a herní příslušenství.</li>
                <li>Počítače, notebooky a jejich komponenty.</li>
                <li>Zařízení na díly (po zalití, s vadnou deskou apod.).</li>
            </ul>

            <h3 style="margin-top:1.6rem">Jak to probíhá</h3>
            <div class="kroky" style="grid-template-columns:1fr;margin-top:.8rem">
                <div class="kroky__i"><div class="kroky__n">1</div><h3>Pošlete popis a fotky</h3>
                    <p>Model, stav, příslušenství a případné závady. Čím víc podrobností, tím přesnější nabídka.</p></div>
                <div class="kroky__i"><div class="kroky__n">2</div><h3>Dostanete nabídku</h3>
                    <p>Ozvu se s orientační cenou. Nic vás nezavazuje.</p></div>
                <div class="kroky__i"><div class="kroky__n">3</div><h3>Předání a platba</h3>
                    <p>Nejlépe osobně ve Zlíně, vezměte si doklad totožnosti. Zaslání poštou je možné jen po domluvě,
                        jak ověřím vaši totožnost. Po kontrole zařízení a podpisu dokladu o výkupu platím hotově či převodem.</p></div>
            </div>

            <h3 style="margin-top:1.6rem">Podmínky výkupu</h3>
            <ul class="prose">
                <li>Před výkupem musím podle § 31 odst. 4 živnostenského zákona ověřit vaši totožnost a vést evidenci
                    vykoupeného zboží. Údaje z dokladu opíšu, kopii nedělám. Bez ověření zařízení vykoupit nemohu.</li>
                <li>Prodat mi můžete jen zařízení, které je vaše a není kradené, zastavené ani na splátky s výhradou vlastnictví.</li>
                <li>Vykupuji jen od osob starších 18 let.</li>
                <li>Před předáním odhlaste své účty a smažte osobní data.</li>
                <li>Kupní smlouva vzniká až dohodou o ceně po kontrole zařízení. O výkupu dostanete doklad.</li>
            </ul>
            <p class="cenik-pozn">Jak nakládám s údaji, najdete
                v <a href="{{ route('web.pravni', 'ochrana-osobnich-udaju') }}">zásadách ochrany osobních údajů</a>.</p>
        </div>

        <div id="poptavka">
            <h2>Nabídněte zařízení</h2>
            @include('web.partials.poptavka-form', ['typ' => 'vykup'])
        </div>
    </div>
</section>
@endsection
