<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Položka zakázky patří ke konkrétnímu zařízení (cena za každé zařízení zvlášť)
     * a zakázka si pamatuje, ze které byla odštěpena (vydání části zakázky).
     */
    public function up(): void
    {
        Schema::table('zakazka_polozky', function (Blueprint $table) {
            $table->foreignId('zarizeni_id')->nullable()->after('zakazka_id')->constrained('zarizeni')->nullOnDelete();
        });

        Schema::table('zakazky', function (Blueprint $table) {
            $table->foreignId('rozdeleno_z_id')->nullable()->after('reklamace_k_id')->constrained('zakazky')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('zakazka_polozky', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zarizeni_id');
        });

        Schema::table('zakazky', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rozdeleno_z_id');
        });
    }
};
