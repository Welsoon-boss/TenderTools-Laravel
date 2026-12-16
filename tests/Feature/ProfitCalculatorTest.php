<?php

namespace Tests\Feature;

use App\Livewire\Tender\ProfitCalculator;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfitCalculatorTest extends TestCase
{
    public function test_default_example_and_profit(): void
    {
        Livewire::test(ProfitCalculator::class)
            ->assertSet('initialPrice', 500000)->assertSet('discount', 10)
            ->assertSet('purchaseCost', 300000)->assertSet('deliveryCost', 15000)->assertSet('additionalCosts', 0)
            ->assertSet('results', [
                'contractPrice' => 450000, 'totalCosts' => 315000, 'profit' => 135000,
                'margin' => 30, 'returnOnCost' => 42.86, 'breakEven' => 37, 'alwaysLoss' => false,
            ])->assertSee('135 000,00 ₽')->assertSee('42,86 %');
    }

    public function test_changes_and_rounding_to_kopecks(): void
    {
        Livewire::test(ProfitCalculator::class)
            ->set('initialPrice', '100.01')->set('discount', 50)
            ->set('purchaseCost', 10)->set('deliveryCost', 5)->set('additionalCosts', '0.01')
            ->assertHasNoErrors()->assertSet('results.contractPrice', 50.01)
            ->assertSet('results.totalCosts', 15.01)->assertSet('results.profit', 35);
    }

    public function test_break_even_and_negative_profit(): void
    {
        Livewire::test(ProfitCalculator::class)
            ->set('discount', 37)->assertSet('results.profit', 0)->assertSet('results.margin', 0)
            ->set('discount', 40)->assertSet('results.profit', -15000)->assertSet('results.margin', -5)
            ->set('purchaseCost', 500000)->assertSee('убыточна даже без снижения')
            ->assertSetStrict('results.breakEven', null);
    }

    public function test_fractional_limit_does_not_round_up(): void
    {
        Livewire::test(ProfitCalculator::class)
            ->set('initialPrice', 300)->set('purchaseCost', 100)->set('deliveryCost', 0)
            ->assertSet('results.breakEven', 66.66)->set('discount', 66.66)->assertSet('results.profit', 0.02);
    }

    public function test_full_discount_and_zero_denominators(): void
    {
        Livewire::test(ProfitCalculator::class)
            ->set('discount', 100)->assertHasNoErrors()->assertSet('results.profit', -315000)
            ->assertSetStrict('results.margin', null)->assertSee('—')
            ->set('purchaseCost', 0)->set('deliveryCost', 0)
            ->assertSetStrict('results.returnOnCost', null)->assertSet('results.breakEven', 100)
            ->set('discount', 0)->assertSet('results.margin', 100)
            ->set('initialPrice', 0)->assertSetStrict('results.breakEven', null)->assertSet('results.profit', 0);
    }

    public static function invalidInputs(): array
    {
        return [
            ['initialPrice', ''], ['discount', 101], ['discount', -1], ['deliveryCost', -1],
            ['purchaseCost', 'ошибка'], ['additionalCosts', null], ['discount', '1.111'],
            ['purchaseCost', '1e99'], ['initialPrice', []], ['initialPrice', 1000000000000],
        ];
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_input_hides_results_until_corrected($field, $value): void
    {
        Livewire::test(ProfitCalculator::class)
            ->set($field, $value)->assertHasErrors($field)->assertSee('Исправьте ошибки')
            ->assertDontSee('135 000,00 ₽')->assertSetStrict('results', null)
            ->set($field, 5)->assertHasNoErrors()->assertSee('Цена контракта');
    }

    public function test_reset_zeroes_all_inputs_and_clears_errors(): void
    {
        Livewire::test(ProfitCalculator::class)->set('additionalCosts', 12345)
            ->set('initialPrice', '')->assertHasErrors('initialPrice')
            ->call('resetCalculator')->assertHasNoErrors()
            ->assertSetStrict('initialPrice', 0)
            ->assertSetStrict('discount', 0)
            ->assertSetStrict('purchaseCost', 0)
            ->assertSetStrict('deliveryCost', 0)
            ->assertSetStrict('additionalCosts', 0)
            ->assertSet('results', [
                'contractPrice' => 0, 'totalCosts' => 0, 'profit' => 0,
                'margin' => null, 'returnOnCost' => null, 'breakEven' => null, 'alwaysLoss' => false,
            ])->assertSee('0,00 ₽')->assertSee('—');
    }
}
