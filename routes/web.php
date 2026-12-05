<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\PostaController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\TiskController;
use App\Http\Controllers\VerejnyController;
use App\Http\Controllers\Web\CenikController;
use App\Http\Controllers\Web\ChatController;
use App\Http\Controllers\Web\KontrolaController;
use App\Http\Controllers\Web\OpravyController;
use App\Http\Controllers\Web\PoptavkaController;
use App\Http\Controllers\Web\WebController;
use App\Http\Controllers\WebAuthn\WebAuthnLoginController;
use App\Http\Controllers\WebAuthn\WebAuthnRegisterController;
use App\Http\Controllers\ZalohaController;
use App\Models\Zakazka;
use App\Support\QrPlatba;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Přihlašovací brána veřejného webu (stránka „ve výstavbě") – ověří heslo
 * z config/web.php a pustí dál. Middleware App\Http\Middleware\WebGate.
 */
Route::post('/vstup', function (Request $request) {
    $heslo = (string) config('web.gate_heslo');

    if ($heslo !== '' && hash_equals($heslo, (string) $request->input('heslo'))) {
        $request->session()->put('web_gate_ok', true);

        return redirect('/');
    }

    return redirect('/')->with('web_gate_error', 'Nesprávné heslo, zkuste to znovu.');
})->name('web.vstup');

Route::get('/odhlasit', function (Request $request) {
    $request->session()->forget('web_gate_ok');

    return redirect('/');
})->name('web.odhlasit');

/*
 * Veřejný web konzolak.com. V produkci se servíruje z apexu, servisní systém
 * z poddomény servis. – lokálně je vše na jednom hostu (/ = web, /admin = systém).
 */
Route::name('web.')->group(function () {
    Route::get('/', [WebController::class, 'home'])->name('home');
    Route::get('/opravujeme', [OpravyController::class, 'index'])->name('opravy');
    Route::get('/opravujeme/{slug}', [OpravyController::class, 'detail'])->name('opravy.detail');
    Route::get('/cenik', [CenikController::class, 'index'])->name('cenik');
    Route::get('/jak-to-funguje', [WebController::class, 'jakToFunguje'])->name('jak-to-funguje');
    Route::get('/o-nas', [WebController::class, 'oNas'])->name('o-nas');
    Route::get('/reference', [WebController::class, 'reference'])->name('reference');
    Route::get('/zaslani-zarizeni', [WebController::class, 'zasilani'])->name('zasilani');
    Route::get('/vykup-zarizeni', [WebController::class, 'vykup'])->name('vykup');
    Route::get('/zapujcka-konzoli', [WebController::class, 'zapujcka'])->name('zapujcka');
    Route::get('/caste-dotazy', [WebController::class, 'faq'])->name('faq');
    Route::get('/kontakt', [WebController::class, 'kontakt'])->name('kontakt');
    Route::post('/kontakt', [PoptavkaController::class, 'odeslat'])->name('poptavka');
    Route::post('/chat', [ChatController::class, 'zprava'])->name('chat');

    Route::get('/kontrola-zakazky', [KontrolaController::class, 'form'])->name('kontrola');
    Route::post('/kontrola-zakazky', [KontrolaController::class, 'najdi'])->name('kontrola.najdi');

    Route::get('/pravni/{dokument}', [WebController::class, 'pravni'])->name('pravni');
});

// Příjem e-mailů z Cloudflare Email Workeru (autorizace tokenem v controlleru).
Route::post('api/posta/prijem', [PostaController::class, 'prijem']);

// Veřejné QR platby pro e-maily (chráněné tokenem v URL).
Route::get('qr/faktura/{faktura}/{token}', [TiskController::class, 'qrFaktura'])->name('qr.faktura');
Route::get('qr/zakazka/{zakazka}/{token}', [TiskController::class, 'qrZakazka'])->name('qr.zakazka');

// Veřejná stránka stavu zakázky (QR na servisním dokladu / štítku).
Route::get('z/{zakazka}/{token}', [VerejnyController::class, 'stavZakazky'])->name('verejne.stav');

// Přihlášení přes passkey / otisk (WebAuthn). Registrace jen pro přihlášeného admina.
Route::post('passkey/login/options', [WebAuthnLoginController::class, 'options'])->name('webauthn.login.options');
Route::post('passkey/login', [WebAuthnLoginController::class, 'login'])->name('webauthn.login');
Route::middleware('auth')->group(function () {
    Route::post('passkey/register/options', [WebAuthnRegisterController::class, 'options'])->name('webauthn.register.options');
    Route::post('passkey/register', [WebAuthnRegisterController::class, 'register'])->name('webauthn.register');
});

// Nepřihlášený návštěvník chráněných adres (např. odkaz na PDF) → přihlášení do administrace.
Route::get('login', fn () => redirect('/admin/login'))->name('login');

Route::middleware(['web', 'auth'])->group(function () {
    Route::prefix('tisk')->name('tisk.')->group(function () {
        Route::get('zakazka/{zakazka}/servisni-doklad/{soubor?}', [TiskController::class, 'servisniDoklad'])->name('zakazka.doklad');
        Route::get('zakazka/{zakazka}/servisni-protokol/{soubor?}', [TiskController::class, 'servisniProtokol'])->name('zakazka.protokol');
        Route::get('zakazka/{zakazka}/stitek/{soubor?}', [TiskController::class, 'stitek'])->name('zakazka.stitek');
        Route::get('zakazka/{zakazka}/stitek-png/{soubor?}', [TiskController::class, 'stitekPng'])->name('zakazka.stitek-png');
        Route::get('zapujcni-stitek/{zarizeni?}', [TiskController::class, 'zapujcniStitek'])->name('zapujcni.stitek');
        Route::get('zapujcni-stitek-png/{zarizeni}/{soubor?}', [TiskController::class, 'zapujcniStitekPng'])->name('zapujcni.stitek-png');
        Route::get('zapujcka/{zapujcka}/protokol/{soubor?}', [TiskController::class, 'zapujckaProtokol'])->name('zapujcka.protokol');
        Route::get('zapujcka/{zapujcka}/kauce/{soubor?}', [TiskController::class, 'zapujckaKauce'])->name('zapujcka.kauce');
        Route::get('zapujcka/{zapujcka}/vraceni/{soubor?}', [TiskController::class, 'zapujckaVraceni'])->name('zapujcka.vraceni');
        Route::get('zapujcka/{zapujcka}/vyuctovani/{soubor?}', [TiskController::class, 'zapujckaVyuctovani'])->name('zapujcka.vyuctovani');
        Route::get('zapujcka/{zapujcka}/sada-predani/{soubor?}', [TiskController::class, 'zapujckaSadaPredani'])->name('zapujcka.sada-predani');
        Route::get('zapujcka/{zapujcka}/sada-vraceni/{soubor?}', [TiskController::class, 'zapujckaSadaVraceni'])->name('zapujcka.sada-vraceni');
        Route::get('prodej-dilu/{prodej}/{soubor?}', [TiskController::class, 'prodejDilu'])->name('prodej-dilu');
        Route::get('faktura/{faktura}/{soubor?}', [TiskController::class, 'faktura'])->name('faktura');
        Route::get('nabidka/{nabidka}/{soubor?}', [TiskController::class, 'nabidka'])->name('nabidka');
        Route::get('bazar-stitek-png/{obchod}/{soubor?}', [TiskController::class, 'bazarStitekPng'])->name('bazar.stitek-png');
        Route::get('obchod/{obchod}/{soubor?}', [TiskController::class, 'obchod'])->name('obchod');

        // náhledy z rozpracovaného formuláře (data se předávají přes session)
        Route::get('nahled/nabidka', [TiskController::class, 'nahledNabidka'])->name('nahled.nabidka');
        Route::get('nahled/faktura', [TiskController::class, 'nahledFaktura'])->name('nahled.faktura');
    });

    Route::prefix('export')->name('export.')->group(function () {
        Route::get('sklad', [ExportController::class, 'sklad'])->name('sklad');
        Route::get('naklady/{rok?}', [ExportController::class, 'naklady'])->name('naklady');
        Route::get('penezni-denik/{rok?}', [ExportController::class, 'penezniDenik'])->name('denik');
        Route::get('danove-priznani/{rok?}', [ExportController::class, 'danovePriznani'])->name('dan');
    });

    Route::get('zaloha/stahnout', [ZalohaController::class, 'stahnout'])->name('zaloha.stahnout');

    Route::get('posta/priloha/{zprava}/{index}', [PostaController::class, 'priloha'])->name('posta.priloha');

    Route::post('push/subscribe', [PushController::class, 'subscribe'])->name('push.subscribe');
    Route::post('push/unsubscribe', [PushController::class, 'unsubscribe'])->name('push.unsubscribe');

    // Naskenovaný QR ze štítku/dokladu (stejný token jako veřejná stránka stavu) →
    // rovnou na zakázku v systému, místo na veřejnou stránku pro zákazníka.
    Route::get('stitek/{zakazka}/{token}', function (Zakazka $zakazka, string $token) {
        abort_unless(hash_equals(QrPlatba::token('stav', $zakazka->id), $token), 404);

        return redirect()->route('filament.admin.resources.zakazkas.edit', $zakazka);
    })->name('stitek.otevrit');
});
