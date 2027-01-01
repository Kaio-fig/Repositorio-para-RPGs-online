<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_systems', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('rule_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('game_system_id');
            $table->string('name', 180);
            $table->string('edition', 80);
            $table->boolean('is_core')->default(false);
            $table->timestamps();
            $table->unique(['id', 'game_system_id']);
            $table->foreign('game_system_id')->references('id')->on('game_systems');
        });

        Schema::create('catalog_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('game_system_id');
            $table->unsignedBigInteger('rule_source_id')->nullable();
            $table->integer('owner_id')->nullable();
            $table->string('entry_type', 32);
            $table->string('name', 180);
            $table->string('search_name', 200);
            $table->text('summary')->nullable();
            $table->json('requirements')->nullable();
            $table->json('mechanics')->nullable();
            $table->unsignedSmallInteger('source_page')->nullable();
            $table->boolean('is_homebrew')->default(false);
            $table->timestamps();
            $table->unique(['id', 'game_system_id']);
            $table->index(['game_system_id', 'entry_type', 'search_name'], 'catalog_lookup_idx');
            $table->foreign('game_system_id')->references('id')->on('game_systems');
            $table->foreign(['rule_source_id', 'game_system_id'])
                ->references(['id', 'game_system_id'])->on('rule_sources');
            $table->foreign('owner_id')->references('id')->on('usuarios');
        });

        Schema::create('characters', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->unsignedBigInteger('game_system_id');
            $table->string('name', 100);
            $table->string('resource_mode', 24)->default('pe_sanidade');
            $table->string('progression_mode', 24)->default('nex_patente');
            $table->unsignedTinyInteger('nex')->default(5);
            $table->string('rank', 50)->nullable();
            $table->unsignedBigInteger('class_entry_id')->nullable();
            $table->unsignedBigInteger('origin_entry_id')->nullable();
            $table->unsignedBigInteger('trail_entry_id')->nullable();
            $table->unsignedTinyInteger('strength')->default(1);
            $table->unsignedTinyInteger('agility')->default(1);
            $table->unsignedTinyInteger('intellect')->default(1);
            $table->unsignedTinyInteger('vigor')->default(1);
            $table->unsignedTinyInteger('presence')->default(1);
            $table->unsignedSmallInteger('current_hp')->nullable();
            $table->unsignedSmallInteger('current_pe')->nullable();
            $table->unsignedSmallInteger('current_sanity')->nullable();
            $table->unsignedSmallInteger('current_pd')->nullable();
            $table->timestamps();
            $table->unique(['id', 'game_system_id']);
            $table->index(['user_id', 'game_system_id']);
            $table->foreign('user_id')->references('id')->on('usuarios')->cascadeOnDelete();
            $table->foreign('game_system_id')->references('id')->on('game_systems');
            $table->foreign(['class_entry_id', 'game_system_id'])
                ->references(['id', 'game_system_id'])->on('catalog_entries');
            $table->foreign(['origin_entry_id', 'game_system_id'])
                ->references(['id', 'game_system_id'])->on('catalog_entries');
            $table->foreign(['trail_entry_id', 'game_system_id'])
                ->references(['id', 'game_system_id'])->on('catalog_entries');
        });

        Schema::create('character_rule_sources', function (Blueprint $table) {
            $table->unsignedBigInteger('character_id');
            $table->unsignedBigInteger('rule_source_id');
            $table->unsignedBigInteger('game_system_id');
            $table->primary(['character_id', 'rule_source_id']);
            $table->foreign(['character_id', 'game_system_id'])
                ->references(['id', 'game_system_id'])->on('characters')->cascadeOnDelete();
            $table->foreign(['rule_source_id', 'game_system_id'])
                ->references(['id', 'game_system_id'])->on('rule_sources')->cascadeOnDelete();
        });

        foreach ([
            ['character_powers', 'entry_id', 'selection_type'],
            ['character_rituals', 'entry_id', null],
            ['character_skills', 'entry_id', 'training'],
        ] as [$tableName, $entryColumn, $extraColumn]) {
            Schema::create($tableName, function (Blueprint $table) use ($entryColumn, $extraColumn) {
                $table->unsignedBigInteger('character_id');
                $table->unsignedBigInteger($entryColumn);
                $table->unsignedBigInteger('game_system_id');
                if ($extraColumn === 'selection_type') {
                    $table->string('selection_type', 24);
                }
                if ($extraColumn === 'training') {
                    $table->string('training', 24)->default('trained');
                }
                $table->primary(['character_id', $entryColumn]);
                $table->foreign(['character_id', 'game_system_id'])
                    ->references(['id', 'game_system_id'])->on('characters')->cascadeOnDelete();
                $table->foreign([$entryColumn, 'game_system_id'])
                    ->references(['id', 'game_system_id'])->on('catalog_entries')->cascadeOnDelete();
            });
        }

        Schema::create('character_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('character_id');
            $table->unsignedBigInteger('entry_id');
            $table->unsignedBigInteger('game_system_id');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['id', 'game_system_id']);
            $table->unique(['character_id', 'entry_id']);
            $table->foreign(['character_id', 'game_system_id'])
                ->references(['id', 'game_system_id'])->on('characters')->cascadeOnDelete();
            $table->foreign(['entry_id', 'game_system_id'])
                ->references(['id', 'game_system_id'])->on('catalog_entries')->cascadeOnDelete();
        });

        Schema::create('character_item_modifications', function (Blueprint $table) {
            $table->unsignedBigInteger('character_item_id');
            $table->unsignedBigInteger('entry_id');
            $table->unsignedBigInteger('game_system_id');
            $table->primary(['character_item_id', 'entry_id']);
            $table->foreign(['character_item_id', 'game_system_id'], 'cim_character_system_fk')
                ->references(['id', 'game_system_id'])->on('character_items')->cascadeOnDelete();
            $table->foreign(['entry_id', 'game_system_id'], 'cim_entry_system_fk')
                ->references(['id', 'game_system_id'])->on('catalog_entries')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_item_modifications');
        Schema::dropIfExists('character_items');
        Schema::dropIfExists('character_skills');
        Schema::dropIfExists('character_rituals');
        Schema::dropIfExists('character_powers');
        Schema::dropIfExists('character_rule_sources');
        Schema::dropIfExists('characters');
        Schema::dropIfExists('catalog_entries');
        Schema::dropIfExists('rule_sources');
        Schema::dropIfExists('game_systems');
    }
};
