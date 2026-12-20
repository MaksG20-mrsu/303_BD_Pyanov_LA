<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $serviceIds = array_map('intval', $_POST['service_ids'] ?? []);

    if ($fullName === '') {
        $message = '<p class="err">Укажите ФИО мастера.</p>';
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO masters (full_name, phone) VALUES (?, ?)');
            $stmt->execute([$fullName, $phone]);
            $masterId = (int)$pdo->lastInsertId();

            $link = $pdo->prepare('INSERT INTO master_services (master_id, service_id) VALUES (?, ?)');
            foreach ($serviceIds as $sid) {
                $link->execute([$masterId, $sid]);
            }
            $pdo->commit();
            $message = '<p class="ok">Мастер добавлен.</p>';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $message = '<p class="err">Ошибка: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }
}

$services = $pdo->query('SELECT id, name FROM services ORDER BY name')->fetchAll();
$masters = $pdo->query(<<<SQL
SELECT m.id, m.full_name, m.phone,
       COALESCE(GROUP_CONCAT(s.name, ', '), '—') AS services
FROM masters m
LEFT JOIN master_services ms ON ms.master_id = m.id
LEFT JOIN services s ON s.id = ms.service_id
GROUP BY m.id
ORDER BY m.full_name
SQL)->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Мастера</title></head>
<body>
<p><a href="index.php">← На главную</a></p>
<h1>Добавить мастера</h1>
<?= $message ?>
<form method="post">
    <label>ФИО: <input type="text" name="full_name" required></label>
    <label>Телефон: <input type="text" name="phone"></label>
    <p>Выполняемые работы:</p>
    <?php foreach ($services as $s): ?>
        <label>
            <input type="checkbox" name="service_ids[]" value="<?= (int)$s['id'] ?>" style="min-width:auto">
            <?= htmlspecialchars($s['name']) ?>
        </label>
    <?php endforeach; ?>
    <button type="submit">Сохранить мастера</button>
</form>

<h2>Список мастеров</h2>
<table>
    <tr><th>ID</th><th>ФИО</th><th>Телефон</th><th>Услуги</th></tr>
    <?php foreach ($masters as $m): ?>
        <tr>
            <td><?= (int)$m['id'] ?></td>
            <td><?= htmlspecialchars($m['full_name']) ?></td>
            <td><?= htmlspecialchars($m['phone'] ?? '') ?></td>
            <td><?= htmlspecialchars($m['services']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
</body>
</html>