<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('characters')->whereNull('class_entry_id')->whereNotNull('trail_entry_id')->exists()) {
            throw new RuntimeException('Migração interrompida: há trilhas antigas sem classe associada. Corrija esses registros antes de migrar.');
        }

        Schema::create('character_classes', function (Blueprint $table) {
            $table->unsignedBigInteger('character_id');
            $table->unsignedBigInteger('class_entry_id');
            $table->unsignedBigInteger('trail_entry_id')->nullable();
            $table->unsignedBigInteger('game_system_id');
            $table->enum('role', ['main', 'supplemental']);
            $table->unsignedTinyInteger('stage_count')->nullable();
            $table->primary(['character_id', 'role']);
            $table->unique(['character_id', 'class_entry_id']);
            $table->foreign(['character_id', 'game_system_id'], 'cc_character_system_fk')
                ->references(['id', 'game_system_id'])->on('characters')->cascadeOnDelete();
            $table->foreign(['class_entry_id', 'game_system_id'], 'cc_class_system_fk')
                ->references(['id', 'game_system_id'])->on('catalog_entries');
            $table->foreign(['trail_entry_id', 'game_system_id'], 'cc_trail_system_fk')
                ->references(['id', 'game_system_id'])->on('catalog_entries');
        });

        DB::table('characters')->whereNotNull('class_entry_id')->orderBy('id')->each(
            function (object $character): void {
                DB::table('character_classes')->insert([
                    'character_id' => $character->id,
                    'class_entry_id' => $character->class_entry_id,
                    'trail_entry_id' => $character->trail_entry_id,
                    'game_system_id' => $character->game_system_id,
                    'role' => 'main',
                    'stage_count' => null,
                ]);
            },
        );

        Schema::table('characters', function (Blueprint $table) {
            $table->dropForeign(['class_entry_id', 'game_system_id']);
            $table->dropForeign(['trail_entry_id', 'game_system_id']);
            $table->dropColumn(['class_entry_id', 'trail_entry_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('character_classes')->where('role', 'supplemental')->exists()) {
            throw new RuntimeException(
                'Rollback interrompido: remova ou migre a classe suplementar antes de voltar ao esquema antigo.',
            );
        }

        Schema::table('characters', function (Blueprint $table) {
            $table->unsignedBigInteger('class_entry_id')->nullable();
            $table->unsignedBigInteger('trail_entry_id')->nullable();
            $table->foreign(['class_entry_id', 'game_system_id'], 'characters_legacy_class_fk')
                ->references(['id', 'game_system_id'])->on('catalog_entries');
            $table->foreign(['trail_entry_id', 'game_system_id'], 'characters_legacy_trail_fk')
                ->references(['id', 'game_system_id'])->on('catalog_entries');
        });

        foreach (DB::table('character_classes')->where('role', 'main')->get() as $class) {
            DB::table('characters')->where('id', $class->character_id)->update([
                'class_entry_id' => $class->class_entry_id,
                'trail_entry_id' => $class->trail_entry_id,
            ]);
        }

        Schema::dropIfExists('character_classes');
    }
};
