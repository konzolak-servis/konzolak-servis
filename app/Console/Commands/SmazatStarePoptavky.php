<?php

namespace App\Console\Commands;

use App\Models\Zprava;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Smaže poptávky z webu a chatu starší 12 měsíců, které nevedly k zakázce – slibují to zásady
 * zpracování osobních údajů. Běžných e-mailů ani zpráv zákazníků se zakázkou se netýká.
 */
class SmazatStarePoptavky extends Command
{
    protected $signature = 'poptavky:smazat';

    protected $description = 'Smaže poptávky z webu starší 12 měsíců, které nevedly k zakázce';

    public function handle(): int
    {
        $smazano = 0;

        Zprava::query()
            ->where('smer', 'in')
            ->whereNull('zakazka_id')
            ->where('datum', '<', now()->subMonths(12))
            ->where(fn (Builder $dotaz) => $dotaz
                ->where('message_id', 'like', 'web-%@konzolak.com')
                ->orWhere('message_id', 'like', 'chat-%@konzolak.com'))
            ->whereDoesntHave('zakaznik.zakazky')
            ->each(function (Zprava $zprava) use (&$smazano): void {
                $zprava->delete();
                $smazano++;
            });

        $this->info("Smazáno starých poptávek: {$smazano}");

        return self::SUCCESS;
    }
}
