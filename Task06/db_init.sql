PRAGMA foreign_keys = ON;

-- 1. Справочник сотрудников (Мастера)
CREATE TABLE employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT,
    hire_date DATE NOT NULL DEFAULT (date('now')),
    fired_date DATE DEFAULT NULL, -- Если NULL, значит работает. Позволяет сохранять историю.
    salary_percentage REAL NOT NULL CHECK (salary_percentage >= 0 AND salary_percentage <= 100) -- Процент от выручки
);

-- 2. Справочник услуг
CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    price REAL NOT NULL CHECK (price >= 0)
);

-- 3. Клиенты
CREATE TABLE clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE
);

CREATE TABLE appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    master_id INTEGER NOT NULL,
    appointment_date DATETIME NOT NULL,
    status TEXT NOT NULL DEFAULT 'Запланировано' CHECK (status IN ('Запланировано', 'Выполнено', 'Отменено')),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (master_id) REFERENCES employees(id) ON DELETE RESTRICT
);


CREATE TABLE appointment_services (
    appointment_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (appointment_id, service_id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);


INSERT INTO employees (full_name, phone, hire_date, fired_date, salary_percentage) VALUES
('Иванов Иван (Мастер)', '+79991112233', '2022-01-15', NULL, 30.0),
('Петров Петр (Мастер)', '+79994445566', '2023-03-01', NULL, 25.0),
('Сидоров Сидор (Уволен)', '+79997778899', '2021-05-10', '2023-12-31', 20.0);

INSERT INTO services (name, duration_minutes, price) VALUES
('Замена масла', 30, 1500.0),
('Шиномонтаж (комплект)', 60, 3000.0),
('Компьютерная диагностика', 45, 2000.0);


INSERT INTO clients (full_name, phone) VALUES
('Клиентов Алексей', '+79101112233'),
('Тестова Мария', '+79104445566');

INSERT INTO appointments (client_id, master_id, appointment_date, status) VALUES
(1, 1, '2024-05-20 10:00:00', 'Выполнено'),
(2, 2, '2024-05-21 14:30:00', 'Запланировано');


INSERT INTO appointment_services (appointment_id, service_id) VALUES (1, 1), (1, 3);

INSERT INTO appointment_services (appointment_id, service_id) VALUES (2, 2);