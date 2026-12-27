<?php

namespace Tests\Feature;

use App\Filament\Resources\Obchods\Pages\CreateObchod;
use App\Filament\Resources\Zakazkas\Pages\EditZakazka;
use App\Models\Firma;
use App\Models\Obchod;
use App\Models\User;
use App\Models\Zakazka;
use App\Models\Zakaznik;
use App\Models\Zprava;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ServisDokladyTest extends TestCase
{
    use RefreshDatabase;

    public function test_nova_zakazka_dostane_lhutu_podle_typu_zakaznika(): void
    {
        $this->assertSame(24, $this->zakazka('osoba')->zaruka_mesice);
        $this->assertSame(3, $this->zakazka('firma')->zaruka_mesice);
    }

    public function test_neucinna_lhuta_u_spotrebitele_se_pocita_jako_zakonna(): void
    {
        $zakazka = $this->zakazka('osoba', ['zaruka_mesice' => 3]);
        $this->assertSame('24 měsíců', $zakazka->lhutaText());

        $zakazka->update(['zaruka_mesice' => 12]);
        $this->assertSame('12 měsíců', $zakazka->lhutaText());

        $this->assertSame('3 měsíce', $this->zakazka('firma', ['zaruka_mesice' => 3])->lhutaText());
    }

    public function test_migrace_nahradi_neucinnou_vetu_a_zachova_vlastni_text(): void
    {
        Firma::get()->update([
            'zaruka_mesice' => 3,
            'pravni_text_protokol' => 'Vlastní úvod. Záruka na provedenou opravu je 3 měsíce.',
            'pravni_text_servisni_list' => 'Můj vlastní text.',
        ]);

        (require database_path('migrations/2026_12_28_100000_zakonna_lhuta_oprav_v_dokladech.php'))->up();

        $firma = DB::table('firma')->first();
        $this->assertSame(24, (int) $firma->zaruka_mesice);
        $this->assertStringStartsWith('Vlastní úvod. Spotřebitel může', $firma->pravni_text_protokol);
        $this->assertStringNotContainsString('Záruka na provedenou opravu je 3', $firma->pravni_text_protokol);
        $this->assertSame('Můj vlastní text.', $firma->pravni_text_servisni_list);
    }

    public function test_migrace_presune_doklady_z_verejneho_uloziste(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('public')->put('bazar-doklady/platba.pdf', 'obsah');
        Storage::disk('public')->put('fotky/konzole.jpg', 'foto');

        (require database_path('migrations/2026_12_28_120000_presun_dokladu_do_soukromeho_uloziste.php'))->up();

        Storage::disk('public')->assertMissing('bazar-doklady/platba.pdf');
        $this->assertSame('obsah', Storage::disk('local')->get('bazar-doklady/platba.pdf'));
        Storage::disk('public')->assertExists('fotky/konzole.jpg');
    }

    public function test_vykup_na_dalku_nejde_ulozit_bez_totoznosti(): void
    {
        $this->actingAs(User::factory()->create());

        $zaklad = ['typ' => 'vykup', 'vykup_zpusob' => 'na_dalku', 'kategorie' => 'ps5', 'nazev' => 'PS5', 'cena' => 1000];

        Livewire::test(CreateObchod::class)->fillForm($zaklad + ['protistrana_obcanstvi' => null])->call('create')
            ->assertHasFormErrors(['protistrana_jmeno', 'protistrana_adresa', 'protistrana_narozeni', 'protistrana_misto_narozeni',
                'protistrana_pohlavi', 'protistrana_obcanstvi', 'protistrana_doklad', 'protistrana_doklad_vydal', 'protistrana_doklad_platnost']);

        Livewire::test(CreateObchod::class)->fillForm($zaklad + [
            'protistrana_jmeno' => 'Jan Test', 'protistrana_adresa' => 'Zlín', 'protistrana_narozeni' => '1990-01-01',
            'protistrana_misto_narozeni' => 'Zlín', 'protistrana_pohlavi' => 'muž', 'protistrana_obcanstvi' => 'Česká republika',
            'protistrana_doklad' => 'OP 1', 'protistrana_doklad_vydal' => 'MM Zlín', 'protistrana_doklad_platnost' => '2030-01-01',
            'protistrana_rodne_cislo' => 'tajne',
        ])->call('create')->assertHasNoFormErrors();

        $this->assertSame('tajne', Obchod::sole()->protistrana_rodne_cislo);
        $this->assertNotSame('tajne', DB::table('obchody')->value('protistrana_rodne_cislo'));
    }

    public function test_doklady_se_vytisknou(): void
    {
        $this->actingAs(User::factory()->create());
        $zakazka = $this->zakazka('osoba');
        $vykup = Obchod::create(['nazev' => 'PS5', 'cena' => 100, 'protistrana_jmeno' => 'Jan Test', 'vykup_zpusob' => 'na_dalku']);

        $this->get(route('tisk.zakazka.doklad', $zakazka))->assertOk();
        $this->get(route('tisk.zakazka.protokol', $zakazka))->assertOk();
        $this->get(route('tisk.obchod', $vykup))->assertOk();
        Livewire::test(EditZakazka::class, ['record' => $zakazka->getKey()])->assertOk();
    }

    public function test_smazou_se_jen_stare_poptavky_bez_zakazky(): void
    {
        $sZakazkou = $this->zakazka('osoba')->zakaznik;
        $this->zprava('web-stara@konzolak.com', 13);
        $this->zprava('chat-stara@konzolak.com', 13);
        $this->zprava('web-nova@konzolak.com', 11);
        $this->zprava('bezny-email@example.com', 13);
        $this->zprava('web-zakaznik@konzolak.com', 13, $sZakazkou->id);

        $this->artisan('poptavky:smazat')->assertSuccessful();

        $this->assertEqualsCanonicalizing(
            ['web-nova@konzolak.com', 'bezny-email@example.com', 'web-zakaznik@konzolak.com'],
            Zprava::pluck('message_id')->all(),
        );
    }

    private function zprava(string $messageId, int $mesicu, ?int $zakaznikId = null): void
    {
        Zprava::create(['smer' => 'in', 'message_id' => $messageId, 'predmet' => 'Test',
            'datum' => now()->subMonths($mesicu), 'zakaznik_id' => $zakaznikId]);
    }

    /** @param array<string, mixed> $dalsi */
    private function zakazka(string $typ, array $dalsi = []): Zakazka
    {
        $zakaznik = Zakaznik::create(['jmeno' => 'Jan Test', 'typ' => $typ, 'firma_nazev' => $typ === 'firma' ? 'Test s.r.o.' : null]);

        return Zakazka::create(['zakaznik_id' => $zakaznik->id, 'stav' => 'prijato'] + $dalsi);
    }
}
