<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // До запуска RefreshDatabase исключаем подключение к рабочему файлу, в том числе при кэше конфигурации.
        if ($app['config']['database.default'] !== 'sqlite'
            || $app['config']['database.connections.sqlite.database'] !== ':memory:'
            || $app['config']['database.connections.sqlite.url']) {
            throw new RuntimeException('Для тестов нужна SQLite :memory:. Выполните php artisan config:clear.');
        }

        return $app;
    }
}
