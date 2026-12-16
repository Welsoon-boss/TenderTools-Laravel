<section id="calculator" aria-labelledby="calc-title">
    <div class="heading">
        <h1 id="calc-title">Калькулятор эффективности закупки</h1>
        <button class="secondary" wire:click="resetCalculator"><x-icon name="reset"/> Сбросить</button>
    </div>
    <div class="calc-grid">
        <div class="panel fields">
            @foreach (['initialPrice' => 'Начальная цена контракта', 'discount' => 'Снижение цены', 'purchaseCost' => 'Закупочная стоимость', 'deliveryCost' => 'Доставка', 'additionalCosts' => 'Дополнительные расходы'] as $name => $label)
                <div class="field" wire:key="calc-{{ $name }}">
                    <label for="{{ $name }}">{{ $label }}</label>
                    <div class="unit">
                        <input type="number" step="0.01" min="0" inputmode="decimal" id="{{ $name }}"
                            @if ($name === 'discount') max="100" @endif
                            wire:model.live.debounce.300ms="{{ $name }}"
                            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                        <span>{{ $name === 'discount' ? '%' : '₽' }}</span>
                    </div>
                    @error($name) <small id="{{ $name }}-error" class="error">{{ $message }}</small> @enderror
                </div>
            @endforeach
        </div>
        @php
            $r = $this->results;
            $money = fn ($v) => number_format($v, 2, ',', ' ').' ₽';
            $percent = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 2, ',', ' '), '0'), ',').' %';
        @endphp
        <div class="panel results" aria-live="polite">
            <span class="loading" wire:loading>Расчёт…</span>
            @if ($r)
                <div class="summary {{ $r['profit'] < 0 ? 'loss' : ($r['profit'] == 0 ? 'even' : '') }}">
                    <div class="totals">
                        <div class="profit-label"><x-icon name="trend"/> Расчётная прибыль</div>
                        <strong class="profit">{{ $money($r['profit']) }}</strong>
                        <div class="amount"><i></i>Цена контракта <b>{{ $money($r['contractPrice']) }}</b></div>
                        <div class="amount costs"><i></i>Общие расходы <b>{{ $money($r['totalCosts']) }}</b></div>
                    </div>
                    <div @class(['donut', 'undefined' => $r['margin'] === null]) aria-hidden="true" style="--share: {{ max(0, $r['margin'] ?? 0) }}%">
                        <div>@if ($r['margin'] === null) <b>—</b> @elseif ($r['margin'] < 0) <b>Убыток</b> @else <b>{{ $percent($r['margin']) }}</b><span>Доля прибыли</span> @endif</div>
                    </div>
                </div>
                <div class="metrics">
                    <div>Маржинальность<b>{{ $percent($r['margin']) }}</b></div>
                    <div>Рентабельность затрат<b>{{ $percent($r['returnOnCost']) }}</b></div>
                    <div>Макс. снижение без убытка<b>{{ $percent($r['breakEven']) }}</b></div>
                </div>
                @if ($r['alwaysLoss'])
                    <p class="error">Закупка убыточна даже без снижения цены.</p>
                @endif
            @else
                <div class="empty"><x-icon name="warning"/> Исправьте ошибки в полях для расчёта.</div>
            @endif
        </div>
    </div>
</section>

