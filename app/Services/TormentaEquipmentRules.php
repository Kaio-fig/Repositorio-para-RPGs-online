<?php

namespace App\Services;

class TormentaEquipmentRules
{
    public static function compatible($item, $mod): bool
    {
        $m = $item->mechanics ?? [];
        $r = $mod->requirements ?? [];
        if (empty($m['modifiable']) || !in_array($m['item_type'] ?? '', $r['compatible_types'] ?? [], true)) return false;
        if (!empty($m['no_special_material']) && !empty($mod->mechanics['material'])) return false;
        if (!empty($r['ranged_only']) && (($m['attack_mode'] ?? '') !== 'ranged' || !preg_match('/^(Arco|Besta|Pistola|Mosquete)/u', $item->name))) return false;
        if (!empty($r['melee_only']) && ($m['attack_mode'] ?? '') !== 'melee') return false;
        if (($mod->name === 'Madeira Tollon') && ($m['item_type'] ?? '') === 'weapon'
            && !in_array(mb_strtolower($item->name), ['arco curto', 'arco longo', 'bordão', 'clava', 'lança', 'pique', 'tacape'], true)) return false;
        return true;
    }

    public static function problem($item, $mods): ?string
    {
        if ($mods->pluck('id')->unique()->count() !== $mods->count()) return 'Uma modificação foi repetida.';
        foreach ($mods as $mod) {
            if (!self::compatible($item, $mod)) return 'Modificação incompatível com '.$item->name.'.';
            $r = $mod->requirements ?? [];
            $others = $mods->reject(fn ($other) => $other->id === $mod->id);
            if (array_diff($r['requires'] ?? [], $others->pluck('name')->all())) return 'Falta uma melhoria exigida por '.$mod->name.'.';
            if (array_intersect($r['excludes'] ?? [], $others->pluck('name')->all())) return 'As modificações escolhidas são incompatíveis.';
            if (!empty($r['requires_other_superior']) && !$others->contains(fn ($o) => ($o->mechanics['modification_kind'] ?? '') === 'superior')) {
                return $mod->name.' exige outra melhoria.';
            }
        }
        if ($mods->where('mechanics.modification_kind', 'superior')->count() > 4
            || $mods->where('mechanics.modification_kind', 'enchanted')->count() > 3
            || $mods->filter(fn ($m) => !empty($m->mechanics['material']))->count() > 1) {
            return 'O limite de melhorias, encantos ou materiais especiais foi ultrapassado.';
        }
        return null;
    }

    public static function price($item, $mods): ?float
    {
        $base = $item->mechanics['price'] ?? null;
        if ($base === null) return null;
        $superior = $mods->where('mechanics.modification_kind', 'superior')->count();
        $enchanted = $mods->where('mechanics.modification_kind', 'enchanted')->count();
        $prices = [0, 300, 3000, 9000, 18000];
        $magic = [0, 18000, 36000, 72000];
        if (!isset($prices[$superior], $magic[$enchanted])) return null;
        $total = $base + $prices[$superior] + $magic[$enchanted];
        $material = $mods->first(fn ($m) => !empty($m->mechanics['material']));
        if ($material) {
            $surcharges = [
                'weapon' => [6000,3000,600,1500,1500,1500],
                'armor_light' => [3000,6000,1500,null,6000,1500],
                'armor_heavy' => [6000,18000,3000,null,18000,12000],
                'shield' => [3000,6000,1500,1500,6000,1500],
                'esoteric' => [6000,3000,3000,1500,3000,3000],
            ];
            $index = array_search($material->name, ['Aço-Rubi','Adamante','Gelo Eterno','Madeira Tollon','Matéria Vermelha','Mitral'], true);
            $extra = $surcharges[$item->mechanics['item_type'] ?? ''][$index] ?? null;
            if ($extra === null) return null;
            $total += $extra;
        }
        return $total;
    }
}
