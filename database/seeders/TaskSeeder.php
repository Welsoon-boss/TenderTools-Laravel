<?php

namespace Database\Seeders;

use App\Models\Task;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $examples = [
            ['Подготовить заявку на участие в закупке', 'Проверить комплект документов и заполнить форму на ЭТП.', -1, 'in_progress'],
            ['Подписать государственный контракт', 'Сверить реквизиты сторон и подписать контракт на площадке.', 0, 'new'],
            ['Оформить независимую гарантию', 'Передать в банк проект контракта и расчёт обеспечения.', 1, 'in_progress'],
            ['Согласовать поставку товара', 'Уточнить адрес склада и время приёмки у заказчика.', 3, 'new'],
            ['Подготовить закрывающие документы', 'Направить заказчику акт приёмки и накладную.', 5, 'completed'],
            ['Проверить оплату по контракту', 'Сверить банковскую выписку с суммой контракта.', 10, 'new'],
        ];

        foreach ($examples as [$title, $description, $offset, $status]) {
            Task::firstOrCreate(['title' => $title], [
                'description' => $description,
                'status' => $status,
                'deadline' => today()->addDays($offset),
            ]);
        }
    }
}
