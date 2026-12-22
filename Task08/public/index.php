<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>ЛР 8 — СТО</title>
    <style>
        body { font-family: sans-serif; max-width: 800px; margin: 30px auto; line-height: 1.5; }
        a { display: block; margin: 8px 0; }
        nav a { display: inline-block; margin-right: 15px; }
        label { display: block; margin-top: 10px; }
        input, select { padding: 5px; min-width: 250px; }
        button { margin-top: 15px; padding: 7px 15px; }
        .ok { color: green; }
        .err { color: darkred; }
        table { border-collapse: collapse; margin-top: 15px; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
    </style>
</head>
<body>
<h1>Автосервис (СТО)</h1>
<nav>
    <a href="master.php">1. Мастера и услуги</a>
    <a href="schedule.php">2. График мастеров</a>
    <a href="booking.php">3. Предварительная запись</a>
    <a href="init_db.php">Инициализация БД</a>
</nav>
<p>Если база ещё не создана — сначала откройте «Инициализация БД».</p>
</body>
</html>