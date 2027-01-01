<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->unsignedTinyInteger('nex')->nullable()->default(null)->change();
        });
        Schema::create('character_t20_details', function (Blueprint $table) {
            $table->unsignedBigInteger('character_id')->primary();
            $table->unsignedBigInteger('game_system_id');
            $table->unsignedBigInteger('race_entry_id');
            $table->unsignedTinyInteger('level');
            $table->json('attributes');
            $table->json('choices');
            $table->unsignedSmallInteger('current_mana');
            $table->string('casting_path', 24)->nullable();
            $table->foreign(['character_id', 'game_system_id'], 't20_character_fk')
                ->references(['id', 'game_system_id'])->on('characters')->cascadeOnDelete();
            $table->foreign(['race_entry_id', 'game_system_id'], 't20_race_fk')
                ->references(['id', 'game_system_id'])->on('catalog_entries');
        });
        Schema::create('character_spells', function (Blueprint $table) {
            $table->unsignedBigInteger('character_id');
            $table->unsignedBigInteger('entry_id');
            $table->unsignedBigInteger('game_system_id');
            $table->primary(['character_id', 'entry_id']);
            $table->foreign(['character_id', 'game_system_id'], 'spell_character_fk')
                ->references(['id', 'game_system_id'])->on('characters')->cascadeOnDelete();
            $table->foreign(['entry_id', 'game_system_id'], 'spell_entry_fk')
                ->references(['id', 'game_system_id'])->on('catalog_entries')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('character_t20_details')->exists()) {
            throw new RuntimeException('Rollback interrompido: existem fichas T20. Exporte ou migre esses dados antes.');
        }
        Schema::dropIfExists('character_spells');
        Schema::dropIfExists('character_t20_details');
        Schema::table('characters', function (Blueprint $table) {
            $table->unsignedTinyInteger('nex')->default(5)->change();
        });
    }
};
