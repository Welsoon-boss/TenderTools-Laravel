<?php

namespace App\Livewire\Tender;

use Livewire\Attributes\Computed;
use Livewire\Component;

class ProfitCalculator extends Component
{
    public $initialPrice = 500000;

    public $discount = 10;

    public $purchaseCost = 300000;

    public $deliveryCost = 15000;

    public $additionalCosts = 0;

    protected function rules(): array
    {
        $money = ['bail', 'required', 'numeric', 'min:0', 'max:999999999999.99', 'regex:/^\d+(\.\d{1,2})?$/D'];

        return [
            'initialPrice' => $money,
            'discount' => ['bail', 'required', 'numeric', 'between:0,100', 'regex:/^\d+(\.\d{1,2})?$/D'],
            'purchaseCost' => $money,
            'deliveryCost' => $money,
            'additionalCosts' => $money,
        ];
    }

    protected $messages = [
        '*.required' => 'Заполните поле.',
        '*.numeric' => 'Введите число.',
        '*.min' => 'Сумма не может быть отрицательной.',
        '*.max' => 'Сумма должна быть меньше триллиона рублей.',
        '*.regex' => 'Введите число с точностью до двух знаков после запятой.',
        'discount.between' => 'Снижение должно быть от 0 до 100 %.',
    ];

    public function updated(): void
    {
        $this->validate();
    }

    public function resetCalculator(): void
    {
        $this->initialPrice = 0;
        $this->discount = 0;
        $this->purchaseCost = 0;
        $this->deliveryCost = 0;
        $this->additionalCosts = 0;
        $this->resetValidation();
    }

    #[Computed]
    public function results(): ?array
    {
        if ($this->getErrorBag()->isNotEmpty()) {
            return null;
        }

        // Целые копейки и сотые доли процента. Округление цены до ближайшей копейки.
        $hundredths = static fn ($value): int => (int) round((float) $value * 100);
        $initial = $hundredths($this->initialPrice);
        $costs = $hundredths($this->purchaseCost) + $hundredths($this->deliveryCost) + $hundredths($this->additionalCosts);
        $price = intdiv($initial * (10000 - $hundredths($this->discount)) + 5000, 10000);
        $profit = $price - $costs;

        return [
            'contractPrice' => $price / 100,
            'totalCosts' => $costs / 100,
            'profit' => $profit / 100,
            'margin' => $price ? round($profit / $price * 100, 2) : null,
            'returnOnCost' => $costs ? round($profit / $costs * 100, 2) : null,
            // Не округляем порог вверх, чтобы рекомендуемая скидка не привела к убытку.
            'breakEven' => $initial && $initial >= $costs ? intdiv(($initial - $costs) * 10000, $initial) / 100 : null,
            'alwaysLoss' => $costs > $initial,
        ];
    }

    public function render()
    {
        return view('livewire.tender.profit-calculator');
    }
}
