@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0" || exit /b 1
set "URL=http://127.0.0.1:8000"
if exist "%LOCALAPPDATA%\TenderTools\php84\php.exe" set "PATH=%LOCALAPPDATA%\TenderTools\php84;%PATH%"
where php >nul 2>nul
if errorlevel 1 (
    echo Не найден PHP. Установите PHP 8.4.1 или новее и добавьте его в PATH.
    goto fail
)
php -r "exit(PHP_VERSION_ID >= 80401 && extension_loaded('pdo_sqlite') && extension_loaded('mbstring') && ini_get('variables_order') === 'GPCS' ? 0 : 1);"
if errorlevel 1 (
    echo Проверьте PHP 8.4.1+, pdo_sqlite, mbstring и variables_order=GPCS в php.ini.
    goto fail
)
if not exist "vendor\autoload.php" (
    echo Не найдены зависимости. Выполните composer install по инструкции README.md.
    goto fail
)
if not exist ".env" goto setup
if not exist "database\database.sqlite" goto setup
php artisan --version
if errorlevel 1 goto setup
php -r "$s=@fsockopen('127.0.0.1',8000,$n,$e,0.3); if (!$s) exit(0); fclose($s); $ctx=stream_context_create(['http'=>['timeout'=>2,'follow_location'=>0]]); exit(str_contains((string)@file_get_contents('%URL%',false,$ctx),'<title>TenderTools') ? 1 : 2);"
if errorlevel 2 (
    echo Порт 8000 занят другим приложением или сервер не отвечает.
    goto fail
)
if errorlevel 1 (
    echo TenderTools уже работает. %URL%
    if /i not "%~1"=="--no-browser" start "" "%URL%"
    exit /b 0
)
echo TenderTools   %URL%
echo Для остановки нажмите Ctrl+C. Не закрывайте это окно во время работы.
if /i not "%~1"=="--no-browser" start "" /b php -r "for ($i=0; $i<40; $i++) { usleep(250000); if (str_contains((string)@file_get_contents('%URL%'),'<title>TenderTools')) { exec('start %URL%'); break; } }"
php artisan serve --host=127.0.0.1 --port=8000 --tries=1
if errorlevel 1 goto fail
exit /b 0

:setup
echo Проверьте .env, ключ приложения, базу SQLite и зависимости по инструкции README.md.
:fail
echo Не удалось запустить TenderTools.
pause
exit /b 1
