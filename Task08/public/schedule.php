<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$days = [1 => 'Понедельник', 2 => 'Вторник', 3 => 'Среда', 4 => 'Четверг', 5 => 'Пятница', 6 => 'Суббота', 7 => 'Воскресенье'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $masterId = (int)($_POST['master_id'] ?? 0);
    $day = (int)($_POST['day_of_week'] ?? 0);
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';

    if ($masterId <= 0 || !isset($days[$day]) || $start === '' || $end === '' || $start >= $end) {
        $message = '<p class="err">Проверьте данные: мастер, день недели и время (начало < конец).</p>';
    } else {
        $stmt = $pdo->prepare('INSERT INTO master_schedules (master_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)');
        $stmt->execute([$masterId, $day, $start, $end]);
        $message = '<p class="ok">Запись графика добавлена.</p>';
    }
}

$masters = $pdo->query('SELECT id, full_name FROM masters ORDER BY full_name')->fetchAll();
$rows = $pdo->query(<<<SQL
SELECT ms.id, m.full_name, ms.day_of_week, ms.start_time, ms.end_time
FROM master_schedules ms
JOIN masters m ON m.id = ms.master_id
ORDER BY m.full_name, ms.day_of_week, ms.start_time
SQL)->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>График мастеров</title></head>
<body>
<p><a href="index.php">← На главную</a></p>
<h1>Добавить график работы мастера</h1>
<?= $message ?>
<form method="post">
    <label>Мастер:
        <select name="master_id" required>
            <option value="">— выберите —</option>
            <?php foreach ($masters as $m): ?>
                <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>День недели:
        <select name="day_of_week" required>
            <?php foreach ($days as $num => $name): ?>
                <option value="<?= $num ?>"><?= $name ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Начало: <input type="time" name="start_time" required value="09:00"></label>
    <label>Конец: <input type="time" name="end_time" required value="18:00"></label>
    <button type="submit">Сохранить</button>
</form>

<h2>Текущий график</h2>
<table>
    <tr><th>Мастер</th><th>День</th><th>Время</th></tr>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['full_name']) ?></td>
            <td><?= $days[(int)$r['day_of_week']] ?? '' ?></td>
            <td><?= htmlspecialchars($r['start_time']) ?>–<?= htmlspecialchars($r['end_time']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
</body>
</html>