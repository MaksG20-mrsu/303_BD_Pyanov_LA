PRAGMA foreign_keys = ON;

-- 1. Добавление пяти пользователей (вы и 4 соседа)
-- Дата регистрации берется системная (по умолчанию)
INSERT INTO users (name, email, gender, occupation) VALUES 
('Иванов Иван', 'ivanov@student.ru', 'M', 'Student'),
('Петрова Анна', 'petrova@student.ru', 'F', 'Student'),
('Сидоров Олег', 'sidorov@student.ru', 'M', 'Student'),
('Кузнецова Мария', 'kuznetsova@student.ru', 'F', 'Student'),
('Смирнов Алексей', 'smirnov@student.ru', 'M', 'Student');

-- 2. Добавление трех фильмов разных жанров
INSERT INTO movies (title, year) VALUES 
('Матрица', 1999),
('Крепкий орешек', 1988),
('Дневник памяти', 2004);

-- Привязываем жанры к фильмам
-- Матрица - Sci-Fi
INSERT INTO movie_genres (movie_id, genre_id) 
VALUES (
    (SELECT id FROM movies WHERE title = 'Матрица'), 
    (SELECT id FROM genres WHERE name = 'Sci-Fi') -- Предполагается, что жанры уже есть, если нет - сначала добавьте их в genres
);

-- Крепкий орешек - Action
INSERT INTO movie_genres (movie_id, genre_id) 
VALUES (
    (SELECT id FROM movies WHERE title = 'Крепкий орешек'), 
    (SELECT id FROM genres WHERE name = 'Action')
);

-- Дневник памяти - Romance
INSERT INTO movie_genres (movie_id, genre_id) 
VALUES (
    (SELECT id FROM movies WHERE title = 'Дневник памяти'), 
    (SELECT id FROM genres WHERE name = 'Romance')
);

-- 3. Добавление трех новых отзывов от добавленных пользователей на добавленные фильмы
-- Используем подзапросы для поиска ID по email и названию фильма
INSERT INTO reviews (user_id, movie_id, rating) VALUES 
(
    (SELECT id FROM users WHERE email = 'ivanov@student.ru'), 
    (SELECT id FROM movies WHERE title = 'Матрица'), 
    5.0
),
(
    (SELECT id FROM users WHERE email = 'petrova@student.ru'), 
    (SELECT id FROM movies WHERE title = 'Дневник памяти'), 
    4.5
),
(
    (SELECT id FROM users WHERE email = 'sidorov@student.ru'), 
    (SELECT id FROM movies WHERE title = 'Крепкий орешек'), 
    4.0
);