<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bazarový kus prodaný v rámci zakázky opravy: platí se společně se zakázkou
     * (je to její položka), v bazaru zůstává odkaz na zakázku.
     */
    public function up(): void
    {
        Schema::table('obchody', function (Blueprint $table) {
            $table->foreignId('zakazka_id')->nullable()->after('id')->constrained('zakazky')->nullOnDelete();
        });

        Schema::table('zakazka_polozky', function (Blueprint $table) {
            $table->foreignId('obchod_id')->nullable()->after('sklad_polozka_id')->constrained('obchody')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('zakazka_polozky', fn (Blueprint $table) => $table->dropConstrainedForeignId('obchod_id'));
        Schema::table('obchody', fn (Blueprint $table) => $table->dropConstrainedForeignId('zakazka_id'));
    }
};
