<?php

namespace Database\Seeders;

use App\Models\CatalogEntry;
use App\Models\GameSystem;
use App\Models\RuleSource;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TormentaCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $system = GameSystem::forCode('T20');
        $source = RuleSource::firstOrCreate([
            'game_system_id' => $system->id,
            'name' => 'Tormenta20 — Livro Básico',
            'edition' => 'Jogo do Ano',
        ], ['is_core' => true]);

        $heroes = RuleSource::firstOrCreate([
            'game_system_id' => $system->id,
            'name' => 'Heróis de Arton',
            'edition' => 'v1.1',
        ], ['is_core' => false]);

        $ameacas = RuleSource::firstOrCreate([
            'game_system_id' => $system->id,
            'name' => 'Ameaças de Arton',
            'edition' => 'Tormenta20',
        ], ['is_core' => false]);

        foreach ([
            $source->id => ['t20_starter.json', 't20_powers_basic.json', 't20_spells_basic.json', 't20_equipment_basic.json'],
            $heroes->id => ['t20_powers_heroes.json', 't20_classes_heroes.json', 't20_other_heroes.json', 't20_arsenal_heroes.json'],
            $ameacas->id => ['t20_ameacas.json'],
        ] as $sourceId => $files) {
            foreach ($files as $file) {
                $entries = json_decode(file_get_contents(database_path('seeders/data/'.$file)), true, 512, JSON_THROW_ON_ERROR);
                foreach ($entries as $entry) {
                    $normalized = preg_replace('/[^a-z0-9]/', '', Str::ascii(mb_strtolower($entry['name'])));
                    CatalogEntry::updateOrCreate([
                        'game_system_id' => $system->id,
                        'rule_source_id' => $sourceId,
                        'owner_id' => null,
                        'entry_type' => $entry['entry_type'],
                        'name' => $entry['name'],
                    ], [
                        'search_name' => $normalized,
                        'summary' => $entry['summary'],
                        'source_page' => $entry['source_page'],
                        'mechanics' => $entry['mechanics'],
                        'requirements' => $entry['requirements'],
                        'is_homebrew' => false,
                    ]);
                }
            }
        }
    }
}
