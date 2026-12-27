<?php

namespace App\Support;

use App\Models\Firma;
use App\Models\NavstevaWebu;
use Illuminate\Support\Facades\Cache;

/**
 * Obsah a pomocné údaje pro veřejný web konzolak.com.
 * Texty jsou zatím tady (draft) – později se přesunou do editovatelného nastavení.
 */
class Web
{
    /** Jméno podnikatele zapsané v živnostenském rejstříku (značka „Konzolák Zlín" jím není). */
    public const PODNIKATEL = 'Zdeněk Gřešek';

    /** Datum účinnosti právních stránek – změnit při každé úpravě jejich textu. */
    public const PRAVNI_UCINNOST = '28. 12. 2026';

    /** Celkový počet unikátních návštěv webu pro patičku (z cache, obnova po 10 minutách). */
    public static function pocetNavstev(): int
    {
        return (int) Cache::remember('web.pocet_navstev', 600, fn () => NavstevaWebu::count());
    }

    /** Singleton nastavení firmy (kontakt, adresa, IČO…). */
    public static function firma(): Firma
    {
        return Firma::get();
    }

    /** Označení provozovatele pro patičku a právní stránky. */
    public static function provozovatel(): string
    {
        $firma = self::firma();

        return self::PODNIKATEL
            .($firma->ico ? ', IČO '.$firma->ico : '')
            .' ('.($firma->nazev ?: 'Konzolák Zlín').')';
    }

    /** Telefon ve tvaru pro odkaz tel: / wa.me (jen číslice, s předvolbou). */
    public static function telMezinarodne(): ?string
    {
        $tel = preg_replace('/\D+/', '', (string) self::firma()->telefon);
        if (! $tel) {
            return null;
        }
        if (str_starts_with($tel, '420')) {
            return $tel;
        }

        return '420'.ltrim($tel, '0');
    }

    /** Pilíře důvěry pod hero sekcí. */
    public static function duvera(): array
    {
        return [
            ['ikona' => 'bolt', 'titulek' => 'Rychlé vyřízení',
                'text' => 'Běžné závady zpravidla vyřídím během několika dnů.'],
            ['ikona' => 'search', 'titulek' => 'Diagnostika při opravě zdarma',
                'text' => 'Když opravu odmítnete, účtuji diagnostiku podle ceníku.'],
            ['ikona' => 'pin', 'titulek' => 'Osobně ve Zlíně i poštou',
                'text' => 'Přineste zařízení osobně, nebo pošlete Zásilkovnou či poštou.'],
            ['ikona' => 'tag', 'titulek' => 'Cena předem odsouhlasená',
                'text' => 'Opravuji až po vaší e-mailové nebo telefonické domluvě.'],
        ];
    }

    /** 6 kroků „Jak probíhá servis". */
    public static function kroky(): array
    {
        return [
            ['cislo' => 1, 'titulek' => 'Popíšete závadu',
                'text' => 'Zavolejte, napište na WhatsApp nebo vyplňte formulář. Čím přesnější popis, tím přesnější odhad ceny.'],
            ['cislo' => 2, 'titulek' => 'Domluvíme předání',
                'text' => 'Zařízení přinesete osobně do Zlína, nebo ho pošlete poštou či Zásilkovnou. Vždy po předchozí domluvě.'],
            ['cislo' => 3, 'titulek' => 'Diagnostika',
                'text' => 'Zjistím, co zařízení přesně trápí, a ozvu se s návrhem řešení a cenou.'],
            ['cislo' => 4, 'titulek' => 'Schválíte cenu',
                'text' => 'Opravuji až po vašem souhlasu. Objeví-li se jiná závada, nejdřív se zeptám.'],
            ['cislo' => 5, 'titulek' => 'Oprava',
                'text' => 'Běžné závady zpravidla zvládnu během několika dnů. Průběh sledujete online přes Kontrolu zakázky.'],
            ['cislo' => 6, 'titulek' => 'Vrácení a doklad',
                'text' => 'Opravené zařízení vydám osobně, nebo ho zabalím a pošlu zpět. Dostanete servisní protokol.'],
        ];
    }

    /** „Nejčastější problémy" na úvodní stránce; `q` = hledaný výraz v ceníku. */
    public static function problemy(): array
    {
        return [
            ['titulek' => 'Přehřívá se a hučí', 'q' => 'čištění',
                'text' => 'Důkladné čištění, nová teplovodivá pasta nebo tekutý kov.'],
            ['titulek' => 'Žádný obraz / HDMI', 'q' => 'HDMI',
                'text' => 'Výměna HDMI konektoru, případně obrazového čipu.'],
            ['titulek' => 'Drift ovladače', 'q' => 'drift',
                'text' => 'Oprava nebo výměna páček, magnetické Hall / TMR páčky, kalibrace.'],
            ['titulek' => 'Nečte disk, nejde zapnout', 'q' => 'mechanik',
                'text' => 'Oprava optické mechaniky nebo napájecího zdroje.'],
        ];
    }

    /** Rychlé kontakty (odkazy pro tlačítka Zavolat / WhatsApp / Messenger). */
    public static function kontakty(): array
    {
        $tel = self::telMezinarodne();

        return [
            'tel' => $tel ? 'tel:+'.$tel : null,
            'whatsapp' => $tel ? 'https://wa.me/'.$tel : null,
            'messenger' => 'https://m.me/Konzolak.Zlin',
        ];
    }

    /** Otevírací doba (stejná jako ve strukturovaných datech pro Google). */
    public static function oteviraciDoba(): string
    {
        return 'Po–Pá 9:00–13:00 a 15:00–17:00';
    }

    /**
     * Podstránky „Opravujeme". Klíč = slug v URL.
     * `platformy` = klíče z App\Support\Platformy (pro chipy a odkaz do ceníku).
     */
    public static function sluzby(): array
    {
        return [
            'playstation' => [
                'nadpis' => 'Servis Sony PlayStation ve Zlíně',
                'perex' => 'Profesionální servis a opravy herních konzolí Sony PlayStation – od PlayStation 5 po starší generace a ovladače DualSense.',
                'platformy' => ['ps5', 'ps4', 'ps3', 'ps2', 'ps1'],
                'modely' => ['PlayStation 5', 'PlayStation 5 Slim', 'PlayStation 4 / Slim / Pro', 'PlayStation 3', 'DualSense', 'DualShock 4'],
                'opravy' => [
                    'Oprava HDMI konektoru', 'Výměna ventilátoru', 'Čištění a přepastování',
                    'Oprava základní desky', 'Nefunkční mechanika / nečte hry', 'DualSense / DualShock drift páčky',
                    'Nenabíjí se ovladač', 'Přehřívání a samovolné vypínání',
                ],
            ],
            'xbox' => [
                'nadpis' => 'Servis Microsoft Xbox ve Zlíně',
                'perex' => 'Opravy konzolí Microsoft Xbox všech generací – Xbox Series X/S, Xbox One i Xbox 360 – a bezdrátových ovladačů.',
                'platformy' => ['xbox_series', 'xbox_one', 'xbox_360'],
                'modely' => ['Xbox Series X', 'Xbox Series S', 'Xbox One / S / X', 'Xbox 360', 'ovladač Xbox'],
                'opravy' => [
                    'Oprava HDMI konektoru', 'Výměna ventilátoru', 'Výměna optické mechaniky',
                    'Oprava základní desky', 'Čištění a přepastování', 'Drift páčky ovladače',
                    'Nenabíjí / nefunkční ovladač', 'Přehřívání a vypínání',
                ],
            ],
            'nintendo' => [
                'nadpis' => 'Servis Nintendo ve Zlíně',
                'perex' => 'Opravy konzolí Nintendo – Nintendo Switch, Switch OLED, Switch Lite i starší Wii a 3DS – včetně Joy-Conů.',
                'platformy' => ['switch', 'wii', '3ds'],
                'modely' => ['Nintendo Switch', 'Switch OLED', 'Switch Lite', 'Joy-Con', 'Wii / Wii U', 'Nintendo 3DS / DS'],
                'opravy' => [
                    'Joy-Con drift (výměna joysticku)', 'Výměna USB-C konektoru', 'Výměna displeje',
                    'Výměna baterie', 'Nefunkční dotyk', 'Nenabíjí se', 'Nepřipojí se k dokovací stanici',
                    'Čištění a přepastování',
                ],
            ],
            'pc-a-notebooky' => [
                'nadpis' => 'Servis PC a notebooků ve Zlíně',
                'perex' => 'Servis počítačů a notebooků, čištění, výměna komponent, návrh a upgrade herních i pracovních sestav.',
                'platformy' => ['pc', 'notebook'],
                'modely' => ['stolní PC', 'herní sestavy', 'notebooky', 'all-in-one'],
                'opravy' => [
                    'Čištění a výměna teplovodivé pasty', 'Upgrade (SSD, RAM, grafická karta)',
                    'Výměna napájecího zdroje', 'Reinstalace systému', 'Odvirování a zrychlení',
                    'Výměna displeje / klávesnice notebooku', 'Nestartuje / modrá obrazovka',
                    'Návrh nové sestavy na míru',
                ],
            ],
            'ovladace' => [
                'nadpis' => 'Oprava herních ovladačů ve Zlíně',
                'perex' => 'Nejčastější závada ovladačů je „drift" páčky. Opravím ovladače PlayStation, Xbox i Nintendo.',
                'platformy' => ['ovladac'],
                'modely' => ['DualSense', 'DualShock 4', 'ovladač Xbox Series / One', 'Joy-Con', 'Pro Controller'],
                'opravy' => [
                    'Drift páčky – výměna joysticku', 'Nefunkční tlačítka / spouště',
                    'Výměna USB / nabíjecího konektoru', 'Nenabíjí se / nedrží baterie',
                    'Čištění po zalití', 'Prasklý kryt',
                ],
            ],
        ];
    }

    /** Dlaždice „Co opravujeme" na úvodní stránce (odkaz na podstránky). */
    public static function dlazdice(): array
    {
        $out = [];
        foreach (self::sluzby() as $slug => $s) {
            $out[] = [
                'slug' => $slug,
                'nazev' => match ($slug) {
                    'playstation' => 'PlayStation',
                    'xbox' => 'Xbox',
                    'nintendo' => 'Nintendo',
                    'pc-a-notebooky' => 'PC a notebooky',
                    'ovladace' => 'Ovladače',
                    default => $s['nadpis'],
                },
                'perex' => $s['perex'],
            ];
        }

        return $out;
    }

    /** Odkaz na Facebook stránku firmy. */
    public static function facebookUrl(): string
    {
        return 'https://www.facebook.com/Konzolak.Zlin';
    }

    /**
     * Zdroje hodnocení (agregátní čísla) – Facebook aktivní, ostatní se doplní, až
     * budou profily založené. Klíč = interní id zdroje, použité i u jednotlivých
     * recenzí v recenze().
     */
    public static function zdrojeRecenzi(): array
    {
        return [
            'facebook' => [
                'nazev' => 'Facebook',
                'url' => self::facebookUrl().'/reviews',
                'procento' => 100,
                'pocet' => 5,
                'popis' => '5 recenzí · 140 sledujících',
            ],
            // 'google' => ['nazev' => 'Google', 'url' => '...', 'procento' => null, 'pocet' => null, 'popis' => 'zatím nezaloženo'],
            // 'firmy' => ['nazev' => 'Firmy.cz', ...],
        ];
    }

    /**
     * Jednotlivé recenze napříč zdroji (ručně přepsané – žádný ze zdrojů nemá veřejné
     * API na recenze bez schválené aplikace/ověření firmy). `zdroj` = klíč ze
     * zdrojeRecenzi(). Aktualizováno 2026-09-11 – 4 z 5 facebookových recenzí přidány
     * ze screenshotů, co poslal zákazník (FB je bez loginu neukáže). 1 recenze
     * (5. z FB) zatím chybí – doplnit, až přijde.
     */
    public static function recenze(): array
    {
        return [
            [
                'zdroj' => 'facebook',
                'jmeno' => 'Pepik Modrei',
                'datum' => '12. listopadu 2026',
                'datum_iso' => '2026-11-12',
                'text' => 'Dnes mi přišel ovladač od tohohle chlapíka. Cítím jako svoji povinnost dát světu '
                    .'vědět, jak to dopadlo, protože tenhle pán nejenom ví, co dělá, on má k tomu ještě '
                    .'skvělé ceny a slušné jednání. Mohu jen doporučit! …ještě jednou děkuji za vaši '
                    .'práci, jsem spokojen!',
            ],
            [
                'zdroj' => 'facebook',
                'jmeno' => 'Petr Mamica',
                'datum' => '10. září 2025',
                'datum_iso' => '2025-09-10',
                'text' => 'Driftoval mě ovladač k PS5, oprava proběhla naprosto v pořádku, ráno dovezeno '
                    .'a odpoledne jsem měl ovladač zpět. Ještě jednou díky, velká spokojenost, '
                    .'určitě servis doporučuji.',
            ],
            [
                'zdroj' => 'facebook',
                'jmeno' => 'Roman Smladas',
                'datum' => '7. září 2023',
                'datum_iso' => '2023-09-07',
                'text' => 'Oprava DualShocku PS4 – top rychlost, cca za 22 hodin opravený. '
                    .'Max spokojenost, doporučuji všem.',
            ],
            [
                'zdroj' => 'facebook',
                'jmeno' => 'Martin Hulík',
                'datum' => '4. května 2023',
                'datum_iso' => '2023-05-04',
                'text' => 'Můžu jen doporučit, rychlá a kvalitní práce. Vyčištěná konzole '
                    .'a sestavený počítač, vše v pořádku.',
            ],
            [
                'zdroj' => 'facebook',
                'jmeno' => 'Josef Holub',
                'datum' => '3. května 2023',
                'datum_iso' => '2023-05-03',
                'text' => 'Každoroční čištění konzole, oprava notebooku – vždy vše v naprostém '
                    .'pořádku a hlavně rychle. Můžu doporučit.',
            ],
        ];
    }

    /** Časté dotazy (draft – zákazník doplní/upraví). */
    public static function faq(): array
    {
        return [
            ['q' => 'Kolik stojí oprava?',
                'a' => 'Orientační ceny běžných úkonů najdete v ceníku. Přesnou cenu řeknu až po diagnostice a opravuji vždy až po vašem odsouhlasení.'],
            ['q' => 'Platí se diagnostika?',
                'a' => 'Pokud opravu provedu, diagnostiku neúčtuji. Pokud se oprava nevyplatí nebo ji odmítnete, účtuji diagnostiku podle ceníku.'],
            ['q' => 'Jak dlouho oprava trvá?',
                'a' => 'Běžné opravy zvládnu řádově do několika dnů. Pokud je potřeba objednat díl, dám vědět předem.'],
            ['q' => 'Jakou mám záruku na opravu?',
                'a' => 'Spotřebitel může reklamovat vadu opravy, která se projeví do 24 měsíců od převzetí. Kratší doba platí, jen pokud si ji předem výslovně ujednáme. Reklamaci vyřídím do 30 dnů. Podrobnosti najdete v reklamačním řádu.'],
            ['q' => 'Přijdu o data v zařízení?',
                'a' => 'Snažím se data zachovat, ale u některých oprav nelze jejich ztrátu vyloučit. Před předáním si prosím vše zálohujte.'],
            ['q' => 'Můžu zařízení poslat poštou?',
                'a' => 'Ano. Zabalte ho do dostatečné výplně, přiložte popis závady a kontakt (telefon, e-mail) a pošlete Zásilkovnou nebo poštou. Adresu najdete v kontaktech.'],
            ['q' => 'Opravujete i konzole koupené v bazaru?',
                'a' => 'Ano. U použitých a starších zařízení jen předem upozorním, pokud je něco na hraně životnosti.'],
            ['q' => 'Půjčujete konzole?',
                'a' => 'Ano – PlayStation 5 a ovladače na den nebo celý víkend, za vratnou kauci. Po dobu opravy vám podle dostupnosti půjčím náhradní konzoli zdarma. Podrobnosti a ceník najdete na stránce Zápůjčka konzolí.'],
            ['q' => 'Vykupujete staré konzole?',
                'a' => 'Ano – konzole, ovladače i počítače, funkční i nefunkční. Pošlete popis přes stránku Výkup zařízení. Ze zákona musím před výkupem ověřit totožnost prodávajícího, vezměte si proto doklad totožnosti.'],
        ];
    }
}
