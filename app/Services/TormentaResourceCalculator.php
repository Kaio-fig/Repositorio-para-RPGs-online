<?php

namespace App\Services;

class TormentaResourceCalculator
{
    public function trainingBonus(int $level): int
    {
        return $level >= 15 ? 6 : ($level >= 7 ? 4 : 2);
    }

    public function calculate(array $class, array $race, array $attributes, int $level, array $powers = []): array
    {
        $hp = $class['hp_initial'] + $attributes['constitution']
            + ($level - 1) * ($class['hp_per_level'] + $attributes['constitution']);
        $mana = ($class['mana_per_level'] + ($race['mana_per_level'] ?? 0)) * $level;
        if (($class['casting'] ?? null) === 'mago') {
            $mana += max(0, $attributes['intelligence']);
        }
        if (isset($class['casting_attribute'])) $mana += max(0, $attributes[$class['casting_attribute']]);
        foreach ($powers as $power) {
            $hp += ($power['hp_per_level'] ?? 0) * $level;
            $mana += ($power['mana_per_two_levels'] ?? 0) * intdiv($level, 2);
            $mana += ($power['mana_per_level'] ?? 0) * $level;
            $mana += ($power['mana_odd_levels'] ?? 0) * intdiv($level + 1, 2);
        }

        return ['hp' => max(1, $hp), 'mana' => max(0, $mana)];
    }
}
