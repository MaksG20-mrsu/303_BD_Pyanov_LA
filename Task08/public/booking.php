<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = (int)($_POST['service_id'] ?? 0);
    $masterId = (int)($_POST['master_id'] ?? 0);
    $date = $_POST['appointment_date'] ?? '';
    $time = $_POST['appointment_time'] ?? '';
    $name = trim($_POST['client_name'] ?? '');
    $phone = trim($_POST['client_phone'] ?? '');

    if (!$serviceId || !$masterId || $name === '' || $phone === '' || $date === '' || $time === '') {
        $message = '<p class="err">Заполните все поля.</p>';
    } else {
        // Проверка, что мастер оказывает выбранную услугу
        $chk = $pdo->prepare('SELECT 1 FROM master_services WHERE master_id = ? AND service_id = ?');
        $chk->execute([$masterId, $serviceId]);

        if (!$chk->fetchColumn()) {
            $message = '<p class="err">Выбранный мастер не выполняет эту услугу.</p>';
        } else {
            try {
                $stmt = $pdo->prepare(<<<SQL
                    INSERT INTO appointments
                        (master_id, service_id, client_name, client_phone, appointment_date, appointment_time)
                    VALUES (?, ?, ?, ?, ?, ?)
                SQL);
                $stmt->execute([$masterId, $serviceId, $name, $phone, $date, $time]);
                $message = '<p class="ok">Вы успешно записаны!</p>';
            } catch (PDOException $e) {
                $message = '<p class="err">Это время уже занято или данные некорректны.</p>';
            }
        }
    }
}

$services = $pdo->query('SELECT id, name FROM services ORDER BY name')->fetchAll();
$appointments = $pdo->query(<<<SQL
SELECT a.id, m.full_name AS master, s.name AS service,
       a.client_name, a.client_phone, a.appointment_date, a.appointment_time
FROM appointments a
JOIN masters m ON m.id = a.master_id
JOIN services s ON s.id = a.service_id
ORDER BY a.appointment_date, a.appointment_time
SQL)->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Предварительная запись</title></head>
<body>
<p><a href="index.php">← На главную</a></p>
<h1>Предварительная запись к мастеру</h1>
<?= $message ?>
<form method="post">
    <label>Услуга:
        <select name="service_id" id="service_id" required>
            <option value="">— выберите услугу —</option>
            <?php foreach ($services as $s): ?>
                <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Мастер:
        <select name="master_id" id="master_id" required>
            <option value="">— сначала выберите услугу —</option>
        </select>
    </label>

    <label>Дата: <input type="date" name="appointment_date" id="appointment_date" required></label>

    <label>Время:
        <select name="appointment_time" id="appointment_time" required>
            <option value="">— выберите дату и мастера —</option>
        </select>
    </label>

    <label>Ваше имя: <input type="text" name="client_name" required></label>
    <label>Телефон: <input type="text" name="client_phone" required></label>

    <button type="submit">Записаться</button>
</form>

<h2>Существующие записи</h2>
<table>
    <tr><th>Дата</th><th>Время</th><th>Услуга</th><th>Мастер</th><th>Клиент</th><th>Телефон</th></tr>
    <?php foreach ($appointments as $a): ?>
        <tr>
            <td><?= htmlspecialchars($a['appointment_date']) ?></td>
            <td><?= htmlspecialchars($a['appointment_time']) ?></td>
            <td><?= htmlspecialchars($a['service']) ?></td>
            <td><?= htmlspecialchars($a['master']) ?></td>
            <td><?= htmlspecialchars($a['client_name']) ?></td>
            <td><?= htmlspecialchars($a['client_phone']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<script>
const serviceSelect = document.getElementById('service_id');
const masterSelect = document.getElementById('master_id');
const dateInput = document.getElementById('appointment_date');
const timeSelect = document.getElementById('appointment_time');

async function loadMasters() {
    masterSelect.innerHTML = '<option value="">— выберите мастера —</option>';
    timeSelect.innerHTML = '<option value="">— выберите дату и мастера —</option>';
    const serviceId = serviceSelect.value;
    if (!serviceId) return;

    const res = await fetch(`api.php?action=masters&service_id=${serviceId}`);
    const masters = await res.json();
    masters.forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.id;
        opt.textContent = m.full_name;
        masterSelect.appendChild(opt);
    });
}

async function loadSlots() {
    timeSelect.innerHTML = '<option value="">— загрузка… —</option>';
    const serviceId = serviceSelect.value;
    const masterId = masterSelect.value;
    const date = dateInput.value;

    if (!serviceId || !masterId || !date) {
        timeSelect.innerHTML = '<option value="">— выберите дату и мастера —</option>';
        return;
    }

    const res = await fetch(`api.php?action=slots&service_id=${serviceId}&master_id=${masterId}&date=${date}`);
    const slots = await res.json();

    timeSelect.innerHTML = '';
    if (slots.length === 0) {
        timeSelect.innerHTML = '<option value="">— нет свободного времени —</option>';
        return;
    }
    slots.forEach(t => {
        const opt = document.createElement('option');
        opt.value = t;
        opt.textContent = t;
        timeSelect.appendChild(opt);
    });
}

serviceSelect.addEventListener('change', loadMasters);
masterSelect.addEventListener('change', loadSlots);
dateInput.addEventListener('change', loadSlots);
</script>
</body>
</html>