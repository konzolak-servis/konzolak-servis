<?php

namespace Tests\Feature;

use App\Models\Firma;
use App\Models\Zakazka;
use App\Models\Zakaznik;
use App\Support\StavZakazky;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['web.gate_heslo' => null, 'chatbot.api_key' => 'test']);
        Firma::get()->update([
            'nazev' => 'Konzolák Zlín', 'ico' => '74689428', 'ulice' => 'Na Honech I 4905', 'psc' => '760 05',
            'mesto' => 'Zlín', 'email' => 'servis@konzolak.com', 'telefon' => '778 796 868',
        ]);
    }

    /** @return array<string, array{string}> */
    public static function stranky(): array
    {
        $cesty = ['/', '/opravujeme', '/opravujeme/playstation', '/cenik', '/jak-to-funguje', '/o-nas', '/reference',
            '/zaslani-zarizeni', '/vykup-zarizeni', '/zapujcka-konzoli', '/caste-dotazy', '/kontakt', '/kontrola-zakazky',
            '/pravni/ochrana-osobnich-udaju', '/pravni/reklamacni-rad', '/pravni/cookies'];

        return array_combine($cesty, array_map(fn (string $cesta): array => [$cesta], $cesty));
    }

    #[DataProvider('stranky')]
    public function test_stranka_uvadi_podnikatele_a_neobsahuje_rozepsany_text(string $cesta): void
    {
        $this->get($cesta)->assertOk()
            ->assertSee('Zdeněk Gřešek, IČO 74689428')
            ->assertDontSee('Pracovní verze')
            ->assertDontSee('doplní se')
            ->assertDontSee('Sem přijde')
            ->assertDontSee('doplníme');
    }

    public function test_reference_uvadi_ze_recenze_nejsou_overene(): void
    {
        $this->get('/reference')->assertSee('Neověřuji')->assertDontSee('★');
    }

    /** @return array<string, array{string, bool}> */
    public static function overeni(): array
    {
        return [
            'příjmení' => ['Nováková', true],
            'bez diakritiky' => ['novakova', true],
            'celé jméno' => ['Jana Nováková', true],
            'e-mail' => ['jana@example.com', true],
            'telefon' => ['+420 601 234 567', true],
            'část příjmení' => ['ová', false],
            'křestní jméno' => ['Jana', false],
            'část telefonu' => ['234567', false],
            'cizí příjmení' => ['Svoboda', false],
        ];
    }

    #[DataProvider('overeni')]
    public function test_stav_zakazky_vyzaduje_cely_overovaci_udaj(string $udaj, bool $sedi): void
    {
        $zakazka = $this->zakazka();

        $this->assertSame($sedi, StavZakazky::najdi($zakazka->cislo, $udaj) !== null);
    }

    public function test_po_deseti_neuspesnych_pokusech_se_cislo_zakazky_zablokuje(): void
    {
        $zakazka = $this->zakazka();

        for ($i = 0; $i < 10; $i++) {
            $this->assertFalse(StavZakazky::prilisPokusu($zakazka->cislo));
            StavZakazky::najdi($zakazka->cislo, 'Svoboda');
        }

        $this->from('/kontrola-zakazky')
            ->post('/kontrola-zakazky', ['cislo' => $zakazka->cislo, 'overeni' => 'Nováková'])
            ->assertRedirect('/kontrola-zakazky')
            ->assertSessionHas('chyba');
    }

    public function test_zakaznik_se_dostane_na_stav_zakazky(): void
    {
        $zakazka = $this->zakazka();

        $this->followingRedirects()
            ->post('/kontrola-zakazky', ['cislo' => $zakazka->cislo, 'overeni' => 'Nováková'])
            ->assertOk()->assertSee($zakazka->cislo)->assertSee('podle reklamačního řádu');
    }

    private function zakazka(): Zakazka
    {
        $zakaznik = Zakaznik::create(['jmeno' => 'Ing. Jana Nováková', 'email' => 'jana@example.com', 'telefon' => '601 234 567']);
        $zakazka = Zakazka::create(['cislo' => 'SL-2026-0042', 'zakaznik_id' => $zakaznik->id, 'stav' => 'prijato', 'datum_prijeti' => now()]);
        DB::table('zakazky')->where('id', $zakazka->id)->update(['stav' => 'vydano']);

        return $zakazka->refresh();
    }
}
