<?php

namespace App\Services;

use InvalidArgumentException;

class CharacterResourceCalculator
{
    /** @return array<string, int> */
    public function calculate(
        array $classRules,
        int $nex,
        int $vigor,
        int $presence,
        string $mode,
        int $survivorStages = 0,
    ): array
    {
        if (! in_array($nex, [...range(5, 95, 5), 99], true)) {
            throw new InvalidArgumentException('NEX inválido. Use múltiplos de 5 entre 5 e 95, ou 99.');
        }

        if ($vigor < 0 || $vigor > 5 || $presence < 0 || $presence > 5) {
            throw new InvalidArgumentException('Vigor e Presença devem ficar entre 0 e 5.');
        }

        if ($survivorStages < 0 || $survivorStages > 5) {
            throw new InvalidArgumentException('Os estágios suplementares de Sobrevivente devem ficar entre 0 e 5.');
        }

        $advances = intdiv($nex, 5) - 1 + ($nex === 99 ? 1 : 0);
        $values = [
            'hp' => $this->value($classRules, 'hp_initial') + $vigor
                + $advances * ($this->value($classRules, 'hp_per_nex') + $vigor),
        ];

        $values['hp'] += 2 * $survivorStages;

        if ($mode === 'pe_sanidade') {
            $values['pe'] = $this->value($classRules, 'pe_initial') + $presence
                + $advances * ($this->value($classRules, 'pe_per_nex') + $presence);
            $values['sanity'] = $this->value($classRules, 'sanity_initial')
                + $advances * $this->value($classRules, 'sanity_per_nex');
            $values['pe'] += $survivorStages;
            $values['sanity'] += 2 * $survivorStages;

            return $values;
        }

        if ($mode === 'pd') {
            $values['pd'] = $this->value($classRules, 'pd_initial') + $presence
                + $advances * ($this->value($classRules, 'pd_per_nex') + $presence);
            $values['pd'] += 2 * $survivorStages;

            return $values;
        }

        throw new InvalidArgumentException('Modelo de recursos inválido.');
    }

    private function value(array $rules, string $key): int
    {
        if (! isset($rules[$key]) || ! is_numeric($rules[$key])) {
            throw new InvalidArgumentException("A regra da classe não contém o valor '$key'.");
        }

        return (int) $rules[$key];
    }
}
