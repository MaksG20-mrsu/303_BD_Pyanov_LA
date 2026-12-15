<?php
// index.php
$dbFile = __DIR__ . '/station.db';

try {
    $pdo = new PDO("sqlite:$dbFile");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Получаем список мастеров для выпадающего списка
    $stmtMasters = $pdo->query("SELECT id, full_name FROM employees ORDER BY full_name");
    $masters = $stmtMasters->fetchAll(PDO::FETCH_ASSOC);

    // Получаем выбранного мастера из GET-запроса
    $selectedMasterId = isset($_GET['master_id']) && $_GET['master_id'] !== '' ? (int)$_GET['master_id'] : null;

    // Формируем запрос
    $sql = "SELECT 
                e.id AS master_id,
                e.full_name AS master_name,
                a.appointment_date AS work_date,
                s.name AS service_name,
                s.price AS service_cost
            FROM employees e
            JOIN appointments a ON e.id = a.master_id
            JOIN appointment_services aps ON a.id = aps.appointment_id
            JOIN services s ON aps.service_id = s.id";
    
    if ($selectedMasterId !== null) {
        $sql .= " WHERE e.id = :master_id";
    }
    $sql .= " ORDER BY e.full_name ASC, a.appointment_date ASC";

    $stmt = $pdo->prepare($sql);
    if ($selectedMasterId !== null) {
        $stmt->bindValue(':master_id', $selectedMasterId, PDO::PARAM_INT);
    }
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Ошибка БД: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Услуги СТО</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .filter-form { margin-bottom: 20px; }
    </style>
</head>
<body>

    <h1>Список оказанных услуг</h1>

    <div class="filter-form">
        <form method="GET" action="index.php">
            <label for="master_id">Фильтр по мастеру:</label>
            <select name="master_id" id="master_id" onchange="this.form.submit()">
                <option value="">-- Все мастера --</option>
                <?php foreach ($masters as $master): ?>
                    <option value="<?php print $master['id']; ?>" <?php if ($selectedMasterId === (int)$master['id']) print 'selected'; ?>>
                        <?php print htmlspecialchars($master['full_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit">Применить</button></noscript>
        </form>
    </div>

    <?php if (empty($results)): ?>
        <p>Нет данных об оказанных услугах.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID мастера</th>
                    <th>ФИО мастера</th>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th>Стоимость (руб.)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $row): ?>
                    <tr>
                        <td><?php print htmlspecialchars($row['master_id']); ?></td>
                        <td><?php print htmlspecialchars($row['master_name']); ?></td>
                        <td><?php print htmlspecialchars($row['work_date']); ?></td>
                        <td><?php print htmlspecialchars($row['service_name']); ?></td>
                        <td><?php print htmlspecialchars($row['service_cost']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</body>
</html>