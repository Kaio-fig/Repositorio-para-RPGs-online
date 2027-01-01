<?php

namespace Tests\Unit;

use App\Services\CharacterResourceCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CharacterResourceCalculatorTest extends TestCase
{
    private const COMBATANT = [
        'hp_initial' => 20,
        'hp_per_nex' => 4,
        'pe_initial' => 2,
        'pe_per_nex' => 2,
        'sanity_initial' => 12,
        'sanity_per_nex' => 3,
        'pd_initial' => 6,
        'pd_per_nex' => 3,
    ];

    public function test_it_calculates_initial_and_advanced_pe_and_sanity(): void
    {
        $calculator = new CharacterResourceCalculator();

        self::assertSame(
            ['hp' => 21, 'pe' => 3, 'sanity' => 12],
            $calculator->calculate(self::COMBATANT, 5, 1, 1, 'pe_sanidade'),
        );
        self::assertSame(
            ['hp' => 26, 'pe' => 6, 'sanity' => 15],
            $calculator->calculate(self::COMBATANT, 10, 1, 1, 'pe_sanidade'),
        );
    }

    public function test_it_calculates_determination_without_sanity(): void
    {
        self::assertSame(
            ['hp' => 26, 'pd' => 11],
            (new CharacterResourceCalculator())->calculate(self::COMBATANT, 10, 1, 1, 'pd'),
        );
    }

    public function test_it_adds_supplementary_survivor_stages_without_a_second_initial_pool(): void
    {
        $calculator = new CharacterResourceCalculator();

        self::assertSame(
            ['hp' => 23, 'pe' => 4, 'sanity' => 14],
            $calculator->calculate(self::COMBATANT, 5, 1, 1, 'pe_sanidade', 1),
        );
        self::assertSame(
            ['hp' => 31, 'pe' => 8, 'sanity' => 22],
            $calculator->calculate(self::COMBATANT, 5, 1, 1, 'pe_sanidade', 5),
        );
        self::assertSame(
            ['hp' => 31, 'pd' => 17],
            $calculator->calculate(self::COMBATANT, 5, 1, 1, 'pd', 5),
        );
    }

    public function test_it_applies_the_final_99_percent_advance(): void
    {
        $values = (new CharacterResourceCalculator())->calculate(self::COMBATANT, 99, 1, 1, 'pe_sanidade');

        self::assertSame(21 + 19 * 5, $values['hp']);
        self::assertSame(3 + 19 * 3, $values['pe']);
        self::assertSame(12 + 19 * 3, $values['sanity']);
    }

    public function test_it_rejects_invalid_nex(): void
    {
        $calculator = new CharacterResourceCalculator();

        $this->expectException(InvalidArgumentException::class);
        $calculator->calculate(self::COMBATANT, 7, 1, 1, 'pe_sanidade');
    }

    public function test_it_rejects_more_than_five_survivor_stages(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new CharacterResourceCalculator())->calculate(self::COMBATANT, 5, 1, 1, 'pd', 6);
    }

    public function test_it_rejects_an_unknown_resource_mode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new CharacterResourceCalculator())->calculate(self::COMBATANT, 5, 1, 1, 'unknown');
    }
}
