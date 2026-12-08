<?php

namespace Tests\Unit;

use App\Services\Nutrition\NutritionCalculator;
use PHPUnit\Framework\TestCase;

class NutritionCalculatorTest extends TestCase
{
    private NutritionCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new NutritionCalculator();
    }

    public function test_male_moderate_loss_uses_five_hundred_deficit(): void
    {
        $result = $this->calculator->calculate([
            'sex' => 'male',
            'age' => 30,
            'height_cm' => 180,
            'weight_kg' => 80,
            'activity_level' => 'moderate',
            'goal' => 'lose',
        ]);

        $this->assertSame(1780, $result['bmr']);
        $this->assertSame(2759, $result['tdee']);
        $this->assertSame(2259, $result['calories']);
        $this->assertSame(144, $result['protein_g']);
        $this->assertSame(69, $result['fat_g']);
        $this->assertSame(266, $result['carbs_g']);
        $this->assertFalse($result['clamped']);
        $this->assertStringContainsString('تقديرية', $result['disclaimer']);
    }

    public function test_female_loss_is_clamped_to_safe_floor(): void
    {
        $result = $this->calculator->calculate([
            'sex' => 'female',
            'age' => 25,
            'height_cm' => 160,
            'weight_kg' => 60,
            'activity_level' => 'sedentary',
            'goal' => 'lose',
        ]);

        $this->assertSame(1314, $result['bmr']);
        $this->assertSame(1577, $result['tdee']);
        $this->assertSame(1200, $result['calories']);
        $this->assertTrue($result['clamped']);
        $this->assertSame(108, $result['protein_g']);
    }

    public function test_minor_does_not_get_a_deficit(): void
    {
        $result = $this->calculator->calculate([
            'sex' => 'male',
            'age' => 16,
            'height_cm' => 170,
            'weight_kg' => 70,
            'activity_level' => 'moderate',
            'goal' => 'lose',
        ]);

        $this->assertSame($result['tdee'], $result['calories']);
        $this->assertTrue($result['restricted']);
        $this->assertSame('maintain', $result['goal_applied']);
        $this->assertNotNull($result['safety_note']);
    }

    public function test_food_macros_come_from_per_100g_values(): void
    {
        $macros = $this->calculator->fromFood(50, 155, 13, 1.1, 11);

        $this->assertSame(77.5, $macros['calories']);
        $this->assertSame(6.5, $macros['protein_g']);
    }
}
