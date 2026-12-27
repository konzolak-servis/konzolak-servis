<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Zákonná identifikace prodávajícího při nákupu použitého zboží (§ 31 odst. 4 živnostenského zákona). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obchody', function (Blueprint $table) {
            $table->text('protistrana_rodne_cislo')->nullable()->after('protistrana_narozeni'); // šifrované
            $table->string('protistrana_misto_narozeni')->nullable()->after('protistrana_rodne_cislo');
            $table->string('protistrana_pohlavi', 10)->nullable()->after('protistrana_misto_narozeni');
            $table->string('protistrana_obcanstvi')->nullable()->after('protistrana_pohlavi');
            $table->string('protistrana_doklad_vydal')->nullable()->after('protistrana_doklad');
            $table->date('protistrana_doklad_platnost')->nullable()->after('protistrana_doklad_vydal');
        });
    }

    public function down(): void
    {
        Schema::table('obchody', fn (Blueprint $table) => $table->dropColumn([
            'protistrana_rodne_cislo', 'protistrana_misto_narozeni', 'protistrana_pohlavi',
            'protistrana_obcanstvi', 'protistrana_doklad_vydal', 'protistrana_doklad_platnost',
        ]));
    }
};
