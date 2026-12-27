<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lhůta 3 měsíce je vůči spotřebiteli neúčinná (§ 2615 odst. 2 a § 2165 obč. zák.). Výchozí lhůta pro
 * spotřebitele je 24 měsíců, 3 měsíce zůstávají pro podnikatele (viz Zakazka::lhutaMesicu()).
 * Ručně přepsané právní texty se nemění, nahradí se jen původní věty.
 */
return new class extends Migration
{
    private const STARA_VETA = 'Záruka na provedenou opravu je 3 měsíce.';

    private const NOVA_VETA = 'Spotřebitel může vytknout vadu opravy, která se projeví do 24 měsíců od převzetí, není-li v tomto dokladu výslovně ujednána kratší doba (nejméně 12 měsíců u použitého zařízení). S podnikatelem se sjednává lhůta 3 měsíce od převzetí. Reklamaci spotřebitele servis vyřídí do 30 dnů. Podrobnosti upravuje reklamační řád na www.konzolak.com.';

    private const NOVY_SERVISNI_LIST = 'Výše uvedené údaje o ceně a termínu jsou předběžné. Oprava se provede až po odsouhlasení ceny zákazníkem. Před předáním zařízení si zálohujte data; některé opravy vyžadují přeinstalování systému nebo tovární nastavení. Servis neodpovídá za ztrátu dat, kterou nelze při odborném postupu vyloučit, ani za závady, které s opravou nesouvisejí; odpovědnost za škodu způsobenou úmyslně nebo z hrubé nedbalosti tím není dotčena. Práva z vadného plnění se řídí občanským zákoníkem a reklamačním řádem na www.konzolak.com.';

    public function up(): void
    {
        foreach (DB::table('firma')->get(['id', 'zaruka_mesice', 'pravni_text_protokol', 'pravni_text_servisni_list']) as $firma) {
            $zmeny = [];

            if ((int) $firma->zaruka_mesice < 12) {
                $zmeny['zaruka_mesice'] = 24;
            }
            if (str_contains((string) $firma->pravni_text_protokol, self::STARA_VETA)) {
                $zmeny['pravni_text_protokol'] = str_replace(self::STARA_VETA, self::NOVA_VETA, $firma->pravni_text_protokol);
            }
            if (str_starts_with(trim((string) $firma->pravni_text_servisni_list), 'Zákazník bere na vědomí, že veškeré výše uvedené informace')) {
                $zmeny['pravni_text_servisni_list'] = self::NOVY_SERVISNI_LIST;
            }

            if ($zmeny) {
                DB::table('firma')->where('id', $firma->id)->update($zmeny);
            }
        }
    }

    public function down(): void
    {
        // Neúčinná formulace se nevrací.
    }
};
