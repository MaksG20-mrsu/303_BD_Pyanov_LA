<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

function minutes(string $time): int {
    [$h, $m] = array_map('intval', explode(':', $time));
    return $h * 60 + $m;
}

$action = $_GET['action'] ?? '';

if ($action === 'masters') {
    $serviceId = (int)($_GET['service_id'] ?? 0);
    $stmt = $pdo->prepare(<<<SQL
        SELECT m.id, m.full_name
        FROM masters m
        JOIN master_services ms ON ms.master_id = m.id
        WHERE ms.service_id = ?
        ORDER BY m.full_name
    SQL);
    $stmt->execute([$serviceId]);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'slots') {
    $masterId = (int)($_GET['master_id'] ?? 0);
    $serviceId = (int)($_GET['service_id'] ?? 0);
    $date = $_GET['date'] ?? '';

    if (!$masterId || !$serviceId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        echo json_encode([]);
        exit;
    }

    // Проверка, что мастер выполняет услугу
    $check = $pdo->prepare('SELECT 1 FROM master_services WHERE master_id = ? AND service_id = ?');
    $check->execute([$masterId, $serviceId]);
    if (!$check->fetchColumn()) {
        echo json_encode([]);
        exit;
    }

    $durStmt = $pdo->prepare('SELECT duration_min FROM services WHERE id = ?');
    $durStmt->execute([$serviceId]);
    $duration = (int)$durStmt->fetchColumn();
    if ($duration <= 0) $duration = 60;

    $dayOfWeek = (int)(new DateTime($date))->format('N');

    $schStmt = $pdo->prepare('SELECT start_time, end_time FROM master_schedules WHERE master_id = ? AND day_of_week = ?');
    $schStmt->execute([$masterId, $dayOfWeek]);
    $schedules = $schStmt->fetchAll();

    $bookStmt = $pdo->prepare(<<<SQL
        SELECT a.appointment_time, s.duration_min
        FROM appointments a
        JOIN services s ON s.id = a.service_id
        WHERE a.master_id = ? AND a.appointment_date = ?
    SQL);
    $bookStmt->execute([$masterId, $date]);
    $booked = $bookStmt->fetchAll();

    $bookedIntervals = [];
    foreach ($booked as $b) {
        $start = minutes($b['appointment_time']);
        $bookedIntervals[] = [$start, $start + (int)$b['duration_min']];
    }

    $now = new DateTime();
    $slots = [];

    foreach ($schedules as $sch) {
        $workStart = minutes($sch['start_time']);
        $workEnd = minutes($sch['end_time']);

        for ($t = $workStart; $t + $duration <= $workEnd; $t += 30) {
            $slotEnd = $t + $duration;

            // Прошедшее время для сегодняшнего дня
            if ($date === $now->format('Y-m-d')) {
                $nowMin = (int)$now->format('G') * 60 + (int)$now->format('i');
                if ($t <= $nowMin) continue;
            }

            $conflict = false;
            foreach ($bookedIntervals as [$bStart, $bEnd]) {
                if ($t < $bEnd && $slotEnd > $bStart) {
                    $conflict = true;
                    break;
                }
            }
            if ($conflict) continue;

            $slots[] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
        }
    }

    $slots = array_values(array_unique($slots));
    sort($slots);
    echo json_encode($slots);
    exit;
}

echo json_encode([]);