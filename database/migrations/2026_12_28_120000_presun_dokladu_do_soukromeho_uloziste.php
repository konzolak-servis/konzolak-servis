<?php

use App\Console\Commands\ZalohaData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/** Soubory s osobními údaji už nesmí být dostupné přes veřejnou adresu /storage. Cesty v databázi zůstávají stejné. */
return new class extends Migration
{
    public function up(): void
    {
        $this->presunout('public', 'local');
    }

    public function down(): void
    {
        $this->presunout('local', 'public');
    }

    private function presunout(string $odkud, string $kam): void
    {
        foreach (ZalohaData::SOUKROME_SLOZKY as $slozka) {
            foreach (Storage::disk($odkud)->allFiles($slozka) as $soubor) {
                if (! Storage::disk($kam)->exists($soubor)) {
                    $zapsano = Storage::disk($kam)->writeStream($soubor, Storage::disk($odkud)->readStream($soubor));
                    if (! $zapsano || Storage::disk($kam)->size($soubor) !== Storage::disk($odkud)->size($soubor)) {
                        throw new RuntimeException('Soubor se nepodařilo přesunout: '.$soubor);
                    }
                }
                Storage::disk($odkud)->delete($soubor);
            }
        }
    }
};
