<?php

namespace Database\Seeders;

use App\Models\CatalogEntry;
use App\Models\GameSystem;
use App\Models\RuleSource;
use Illuminate\Database\Seeder;

class GameCatalogSeeder extends Seeder
{
    private const FIREARMS = [
        'Espingarda', 'Fuzil de Assalto', 'Fuzil de Caça', 'Fuzil de Precisão',
        'Lança-Chamas', 'Metralhadora', 'Pistola', 'Revólver', 'Submetralhadora',
        'Revólver compacto', 'Pistola pesada', 'Espingarda de cano duplo',
    ];

    private const CROSSBOWS = ['Besta', 'Balestra'];

    private const SOURCES = [
        'OP_BASE' => ['Ordem Paranormal RPG — Livro de Regras', 'v1.2', true],
        'OP_ARQUIVOS' => ['Arquivos Secretos', 'PDF local consultado', false],
        'OP_SOBREVIVENDO' => ['Sobrevivendo ao Horror', 'v1.2', false],
    ];

    public function run(): void
    {
        $op = GameSystem::firstOrCreate(['code' => 'OP'], ['name' => 'Ordem Paranormal']);
        GameSystem::firstOrCreate(['code' => 'T20'], ['name' => 'Tormenta20']);

        $sourceIds = [];
        foreach (self::SOURCES as $code => [$name, $edition, $isCore]) {
            $source = RuleSource::firstOrCreate([
                'game_system_id' => $op->id,
                'name' => $name,
                'edition' => $edition,
            ], ['is_core' => $isCore]);
            $sourceIds[$code] = $source->id;
        }

        foreach (['op_catalog_base.json', 'op_catalog_supplements.json'] as $file) {
            $path = database_path('seeders/data/'.$file);
            $entries = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

            foreach ($entries as $entry) {
                $sourceId = $sourceIds[$entry['source_code']] ?? null;
                if ($sourceId === null || empty($entry['source_page'])) {
                    throw new \RuntimeException('Entrada sem fonte ou página: '.$entry['name']);
                }

                $mechanics = $entry['mechanics'];
                if ($entry['entry_type'] === 'item') {
                    if (in_array($entry['name'], self::FIREARMS, true)) {
                        $mechanics['weapon_family'] = 'firearm';
                    } elseif (in_array($entry['name'], self::CROSSBOWS, true)) {
                        $mechanics['weapon_family'] = 'crossbow';
                    }
                }

                CatalogEntry::updateOrCreate(
                    [
                        'game_system_id' => $op->id,
                        'rule_source_id' => $sourceId,
                        'entry_type' => $entry['entry_type'],
                        'name' => $entry['name'],
                        'owner_id' => null,
                    ],
                    [
                        'search_name' => $entry['search_name'],
                        'summary' => $entry['summary'],
                        'requirements' => $entry['requirements'],
                        'mechanics' => $mechanics,
                        'source_page' => $entry['source_page'],
                        'is_homebrew' => false,
                    ],
                );
            }
        }
    }
}
