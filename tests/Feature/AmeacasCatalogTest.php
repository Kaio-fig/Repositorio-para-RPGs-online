<?php

namespace Tests\Feature;

use App\Models\CatalogEntry;
use App\Models\GameSystem;
use App\Services\TormentaEquipmentRules;
use Database\Seeders\GameCatalogSeeder;
use Database\Seeders\TormentaCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmeacasCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_ameacas_is_scoped_and_idempotent(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $this->seed(TormentaCatalogSeeder::class);
        $this->seed(TormentaCatalogSeeder::class);
        $system = GameSystem::forCode('T20');
        $entries = CatalogEntry::where('game_system_id', $system->id)
            ->whereHas('source', fn ($q) => $q->where('name', 'Ameaças de Arton'));
        $this->assertSame(87, $entries->count());
        $spell = (clone $entries)->where('name', 'Dardo Gélido')->firstOrFail();
        $this->assertSame(1, $spell->mechanics['circle']);
        $this->assertSame('arcane', $spell->mechanics['tradition']);
        $this->assertSame(404, $spell->source_page);
        $artifact = (clone $entries)->where('name', 'Amuleto do Abutre (Ameaças — Mágico)')->firstOrFail();
        $this->assertTrue($artifact->mechanics['reference_only']);
        $this->assertFalse(CatalogEntry::where('game_system_id', GameSystem::forCode('OP')->id)
            ->where('name', 'Dardo Gélido')->exists());
        $vest = (clone $entries)->where('name', 'Veste de Teia de Aranha (Ameaças)')->firstOrFail();
        $material = new CatalogEntry([
            'mechanics' => ['material' => true],
            'requirements' => ['compatible_types' => ['armor_light']],
        ]);
        $this->assertFalse(TormentaEquipmentRules::compatible($vest, $material));
    }
}

