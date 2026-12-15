<?php
// task7_cli.php
$dbFile = __DIR__ . '/station.db';

if (!file_exists($dbFile)) {
    die("Ошибка: База данных station.db не найдена!\n");
}

try {
    $pdo = new PDO("sqlite:$dbFile");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Получаем список всех мастеров для вывода меню
    $stmtMasters = $pdo->query("SELECT id, full_name FROM employees ORDER BY full_name");
    $masters = $stmtMasters->fetchAll(PDO::FETCH_ASSOC);

    print "Доступные мастера:\n";
    foreach ($masters as $m) {
        print "ID: {$m['id']} - {$m['full_name']}\n";
    }

    // 2. Запрашиваем ввод номера мастера
    print "\nВведите ID мастера для фильтрации (или нажмите Enter для вывода всех): ";
    $input = trim(fgets(STDIN));

    // Валидация ввода
    if ($input !== '') {
        if (!is_numeric($input)) {
            die("Ошибка: ID мастера должен быть числом!\n");
        }
        $masterId = (int)$input;
    } else {
        $masterId = null;
    }

    // 3. Формируем SQL-запрос (с использованием подготовленных выражений)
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
    
    if ($masterId !== null) {
        $sql .= " WHERE e.id = :master_id";
    }
    
    $sql .= " ORDER BY e.full_name ASC, a.appointment_date ASC";

    $stmt = $pdo->prepare($sql);
    if ($masterId !== null) {
        $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    }
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($results) === 0) {
        print "\nНет данных об оказанных услугах.\n";
        exit;
    }

    // 4. Вывод таблицы с псевдографикой
    // Функция для правильного выравнивания UTF-8 строк
    function mb_str_pad($str, $pad_len, $pad_str = ' ', $dir = STR_PAD_RIGHT) {
        $str_len = mb_strlen($str, 'UTF-8');
        $pad_len = $pad_len - $str_len;
        if ($pad_len <= 0) return $str;
        $padding = str_repeat($pad_str, $pad_len);
        return $dir == STR_PAD_LEFT ? $padding . $str : $str . $padding;
    }

    // Определяем ширину колонок
    $wId = 5; $wName = 25; $wDate = 20; $wService = 25; $wCost = 10;

    $line = "+" . str_repeat("-", $wId+2) . "+" . str_repeat("-", $wName+2) . "+" . str_repeat("-", $wDate+2) . "+" . str_repeat("-", $wService+2) . "+" . str_repeat("-", $wCost+2) . "+\n";
    
    print "\n" . $line;
    print "| " . mb_str_pad("ID", $wId) . " | " . mb_str_pad("ФИО мастера", $wName) . " | " . mb_str_pad("Дата работы", $wDate) . " | " . mb_str_pad("Услуга", $wService) . " | " . mb_str_pad("Стоимость", $wCost) . " |\n";
    print $line;

    foreach ($results as $row) {
        print "| " . mb_str_pad($row['master_id'], $wId) . " | " 
            . mb_str_pad($row['master_name'], $wName) . " | " 
            . mb_str_pad($row['work_date'], $wDate) . " | " 
            . mb_str_pad($row['service_name'], $wService) . " | " 
            . mb_str_pad($row['service_cost'], $wCost) . " |\n";
    }
    print $line . "\n";

} catch (PDOException $e) {
    die("Ошибка БД: " . $e->getMessage() . "\n");
}