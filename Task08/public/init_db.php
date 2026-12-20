<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    duration_min INTEGER NOT NULL DEFAULT 60 CHECK (duration_min > 0)
);

CREATE TABLE IF NOT EXISTS masters (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT
);

CREATE TABLE IF NOT EXISTS master_services (
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (master_id, service_id),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS master_schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    day_of_week INTEGER NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    CHECK (start_time < end_time),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    client_name TEXT NOT NULL,
    client_phone TEXT NOT NULL,
    appointment_date TEXT NOT NULL,
    appointment_time TEXT NOT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT,
    UNIQUE (master_id, appointment_date, appointment_time)
);
SQL);

// Тестовые данные, если таблицы пустые
if ((int)$pdo->query('SELECT COUNT(*) FROM services')->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO services (name, duration_min) VALUES
        ('Замена масла', 60),
        ('Диагностика подвески', 60),
        ('Ремонт тормозной системы', 90);
    ");

    $pdo->exec("INSERT INTO masters (full_name, phone) VALUES
        ('Иванов Иван Иванович', '+7-900-100-01-01'),
        ('Петров Пётр Петрович', '+7-900-100-02-02'),
        ('Сидоров Сидор Сидорович', '+7-900-100-03-03');
    ");

    // Привязка услуг к мастерам
    $pdo->exec("INSERT INTO master_services (master_id, service_id) VALUES
        (1, 1), (1, 2),
        (2, 2), (2, 3),
        (3, 1);
    ");

    // График: пн–пт с 09:00 до 18:00
    for ($m = 1; $m <= 3; $m++) {
        for ($d = 1; $d <= 5; $d++) {
            $pdo->exec("INSERT INTO master_schedules (master_id, day_of_week, start_time, end_time)
                VALUES ($m, $d, '09:00', '18:00')");
        }
    }
}

echo "База данных готова. <a href='index.php'>На главную</a>";