<?php

namespace App\Services;

class TormentaPowerRules
{
    // Only the playable races and classes are listed here.
    private const DEVOTEES = [
        'Aharadak' => ['*'], 'Allihanna' => ['Elfo'], 'Arsenal' => ['Guerreiro'],
        'Azgher' => ['Arcanista', 'Guerreiro'], 'Hyninn' => [],
        'Kallyadranoch' => ['Elfo', 'Arcanista', 'Guerreiro'], 'Khalmyr' => ['Guerreiro'],
        'Lena' => [], 'Lin-Wu' => ['Guerreiro'], 'Marah' => ['Elfo'],
        'Megalokk' => [], 'Nimb' => ['Arcanista'], 'Oceano' => [],
        'Sszzaas' => ['Arcanista'], 'Tanna-Toh' => ['Arcanista'],
        'Tenebra' => ['Arcanista'], 'Thwor' => [], 'Thyatis' => ['Guerreiro'],
        'Valkaria' => ['*'], 'Wynna' => ['Elfo', 'Arcanista'],
    ];

    public static function deitiesFor(string $race, string $class): array
    {
        return array_keys(array_filter(self::DEVOTEES, fn ($allowed) =>
            $race === 'Humano' || $class === 'Clérigo' || in_array('*', $allowed, true)
            || in_array($race, $allowed, true) || in_array($class, $allowed, true)));
    }

    public static function describe(array $r): string
    {
        $attributes = ['strength' => 'Força', 'dexterity' => 'Destreza', 'constitution' => 'Constituição',
            'intelligence' => 'Inteligência', 'wisdom' => 'Sabedoria', 'charisma' => 'Carisma'];
        $parts = [];
        if (isset($r['class'])) $parts[] = $r['class'];
        if (isset($r['races'])) $parts[] = 'Raça: '.implode(' ou ', $r['races']);
        if (isset($r['min_level']) && $r['min_level'] > 1) $parts[] = 'Nível '.$r['min_level'];
        if (isset($r['attribute'])) $parts[] = ($attributes[$r['attribute']] ?? $r['attribute']).' '.$r['minimum'];
        if (isset($r['also_attribute'])) $parts[] = ($attributes[$r['also_attribute']] ?? $r['also_attribute']).' '.$r['also_minimum'];
        if (isset($r['trained'])) $parts[] = 'Treinado em '.$r['trained'];
        if (isset($r['trained_all'])) $parts[] = 'Treinado em '.implode(' e ', $r['trained_all']);
        if (isset($r['skill_any'])) $parts[] = 'Treinado em '.implode(' ou ', $r['skill_any']);
        if (isset($r['powers'])) $parts[] = implode(', ', $r['powers']);
        if (isset($r['any_powers'])) $parts[] = implode(' ou ', $r['any_powers']);
        if (isset($r['path'])) $parts[] = 'Caminho '.$r['path'];
        if (isset($r['deities'])) $parts[] = 'Devoto de '.implode(' ou ', $r['deities']);
        if (!empty($r['casting'])) $parts[] = 'Conjuração';
        if (isset($r['min_circle'])) $parts[] = $r['min_circle'].'º círculo';
        if (isset($r['proficiency'])) $parts[] = 'Proficiência em '.$r['proficiency'];
        if (isset($r['tormenta_count'])) $parts[] = $r['tormenta_count'].' poderes da Tormenta';
        if (isset($r['spell_required'])) $parts[] = 'Magia '.$r['spell_required'];
        if (isset($r['specialization'])) $parts[] = 'Especialização '.$r['specialization'];
        if (isset($r['configuration'])) $parts[] = $r['configuration'];
        if (isset($r['text'])) $parts[] = 'Referência: '.$r['text'];
        return $parts ? implode(' · ', $parts) : 'Nenhum';
    }

    public static function eligible($power, array $context): bool
    {
        $r = $power->requirements ?? [];
        $attrs = $context['attributes'];
        if (isset($r['configuration']) || isset($r['specialization'])) return false;
        if (isset($r['class']) && $r['class'] !== $context['class']) return false;
        if (isset($r['races']) && !in_array($context['race'] ?? null, $r['races'], true)) return false;
        if (($r['min_level'] ?? 1) > $context['level']) return false;
        if (isset($r['attribute']) && ($attrs[$r['attribute']] ?? -99) < ($r['minimum'] ?? 0)) return false;
        if (isset($r['also_attribute']) && ($attrs[$r['also_attribute']] ?? -99) < ($r['also_minimum'] ?? 0)) return false;
        if (isset($r['trained']) && !in_array($r['trained'], $context['skills'], true)) return false;
        if (isset($r['trained_all']) && array_diff($r['trained_all'], $context['skills'])) return false;
        if (isset($r['skill_any']) && !array_intersect($r['skill_any'], $context['skills'])) return false;
        if (isset($r['path']) && $r['path'] !== $context['path']) return false;
        if (!empty($r['casting']) && !$context['path']) return false;
        if (($r['min_circle'] ?? 0) > $context['circle']) return false;
        if (isset($r['deities']) && !in_array($context['deity'], $r['deities'], true)) return false;
        if (isset($r['proficiency']) && !in_array($r['proficiency'], $context['proficiencies'], true)) return false;
        if (isset($r['spell_required']) && !in_array($r['spell_required'], $context['spells'], true)) return false;
        $names = $context['powers'];
        foreach (($r['powers'] ?? []) as $required) {
            if (!in_array($required, $names, true)) return false;
        }
        if (isset($r['any_powers']) && !array_intersect($r['any_powers'], $names)) return false;
        if (isset($r['tormenta_count']) && $context['tormenta_count'] < $r['tormenta_count']) return false;
        return true;
    }
}