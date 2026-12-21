<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jednoduchá zápůjčka přímo v zakázce (bez kauce a protokolu): zařízení ze zápůjčního skladu nebo ruční text.
     */
    public function up(): void
    {
        Schema::table('zakazky', function (Blueprint $table) {
            $table->foreignId('zapujcka_zarizeni_id')->nullable()->constrained('zapujcni_zarizeni')->nullOnDelete();
            $table->string('zapujcka_popis')->nullable();
            $table->boolean('zapujcka_vraceno')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('zakazky', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zapujcka_zarizeni_id');
            $table->dropColumn(['zapujcka_popis', 'zapujcka_vraceno']);
        });
    }
};
