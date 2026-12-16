<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TenderTools — инструменты специалиста по закупкам</title>
    <link rel="icon" href="/mark.svg?v=2" type="image/svg+xml">
    @livewireStyles
    <link rel="stylesheet" href="/css/app.css?v=2">
</head>
<body>
    <header>
        <div class="wrap top">
            <a class="brand" href="#calculator"><img src="/mark.svg?v=2" width="38" height="38" alt="">TenderTools</a>
            <nav class="tabs" aria-label="Разделы страницы">
                <a href="#calculator" aria-current="true"><x-icon name="calculator"/> Калькулятор</a>
                <a href="#deadlines"><x-icon name="calendar"/> Тендерные сроки</a>
            </nav>
            <span class="subtitle">Инструменты специалиста по государственным закупкам</span>
        </div>
    </header>
    <main class="wrap" data-first="calculator">
        @yield('content')
    </main>
    <footer>
        <div class="wrap bottom">
            <strong>TenderTools</strong>
            <span><x-icon name="database"/> {{ config('app.demo') ? 'Общая временная база задач' : 'Данные задач хранятся на этом компьютере' }}</span>
            <span>Московское время · UTC+3</span>
        </div>
    </footer>
    <script src="/js/sections.js"></script>
    @livewireScripts
</body>
</html>
