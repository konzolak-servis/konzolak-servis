@extends('web.layout')
@section('title', 'Cookies | ' . ($firma->nazev ?? 'Konzolák Zlín'))
@section('robots', 'noindex,follow')

@section('body')
<section class="section">
    <div class="wrap prose">
        <h1>Informace o cookies</h1>

        <p>Tento web používá pouze <strong>technicky nezbytné cookies</strong>:</p>
        <ul>
            <li><strong>{{ config('session.cookie') }}</strong> – udržení relace při odesílání formulářů,
                platnost {{ (int) config('session.lifetime') }} minut od poslední aktivity,</li>
            <li><strong>XSRF-TOKEN</strong> – ochrana formulářů proti zneužití,
                platnost {{ (int) config('session.lifetime') }} minut od poslední aktivity.</li>
        </ul>
        <p>Chat s asistentem si dále ukládá do úložiště vašeho prohlížeče:</p>
        <ul>
            <li><strong>ks_chat_v1</strong> – rozepsanou konverzaci, aby nezmizela při přechodu na jinou stránku; smaže se
                zavřením panelu prohlížeče,</li>
            <li><strong>ks_chat_teaser_do</strong> – informaci, že jste zavřeli pozdrav asistenta nebo otevřeli chat, aby vás
                24 hodin nerušil.</li>
        </ul>
        <p>Tyto údaje nevyžadují váš souhlas. Můžete je kdykoli smazat v nastavení prohlížeče.
            Web <strong>nepoužívá</strong> analytické, marketingové ani cookies třetích stran a
            nesleduje vaše chování napříč weby.</p>
        <p>Počet návštěv zjišťuje web na vlastním serveru bez cookies; podrobnosti jsou
            v <a href="{{ route('web.pravni', 'ochrana-osobnich-udaju') }}">zásadách zpracování osobních údajů</a>.</p>
        <p>Písma webu jsou uložena přímo na jeho serveru. Odkazy na Facebook, WhatsApp či Messenger vás přesměrují
            na tyto služby až po kliknutí.</p>
    </div>
</section>
@endsection
