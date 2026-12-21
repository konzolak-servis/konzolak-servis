<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Zařízení jde v zakázce vytvořit dřív, než je vyplněný zákazník (čeká se na údaje) –
     * k zákazníkovi se přiřadí při uložení zakázky.
     */
    public function up(): void
    {
        Schema::table('zarizeni', function (Blueprint $table) {
            $table->unsignedBigInteger('zakaznik_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('zarizeni', function (Blueprint $table) {
            $table->unsignedBigInteger('zakaznik_id')->nullable(false)->change();
        });
    }
};
