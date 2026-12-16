# TenderTools

Сайт для работы с тендерами на Laravel 12, Livewire 3 и SQLite.
В калькуляторе можно посчитать прибыль и узнать, насколько можно снизить цену.
В разделе «Сроки» можно добавлять задачи и следить за датами их выполнения.

[Открыть сайт](https://tendertools-1uza.onrender.com/). В демоверсии задачи общие и сбрасываются после перезапуска.

## Первый запуск на Windows

Нужны PHP 8.4.1 или новее и Composer. В `php.ini` включите `pdo_sqlite` и `mbstring`, укажите `variables_order = "GPCS"`.

После клонирования откройте PowerShell в папке проекта и выполните команды.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
New-Item database\database.sqlite -ItemType File
php artisan migrate --seed
.\start.bat
```

В следующий раз достаточно открыть `start.bat`.
