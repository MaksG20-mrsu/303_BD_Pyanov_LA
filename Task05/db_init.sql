PRAGMA foreign_keys = ON; -- Включаем поддержку внешних ключей в SQLite

-- 1. Таблица пользователей
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE, -- Не может быть двух одинаковых e-mail
    gender TEXT CHECK (gender IN ('M', 'F', 'Male', 'Female')), -- Ограничение на пол
    register_date TEXT DEFAULT (datetime('now')), -- Значение по умолчанию
    occupation TEXT
);

-- 2. Таблица фильмов
CREATE TABLE movies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    year INTEGER
);

-- 3. Таблица жанров (справочник)
CREATE TABLE genres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- 4. Связующая таблица для жанров (для 3НФ)
CREATE TABLE movie_genres (
    movie_id INTEGER,
    genre_id INTEGER,
    PRIMARY KEY (movie_id, genre_id),
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
);

-- 5. Таблица отзывов (оценок)
CREATE TABLE reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    movie_id INTEGER,
    rating REAL CHECK (rating >= 0 AND rating <= 5), -- Рейтинг от 0 до 5
    timestamp INTEGER DEFAULT (strftime('%s', 'now')),
    -- При удалении пользователя его отзывы удаляются (CASCADE)
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    -- Нельзя удалить фильм, если есть отзывы (RESTRICT)
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE RESTRICT 
);

-- ИНДЕКСЫ для ускорения поиска (по заданию)
-- Поиск по фамилиям пользователей (индексируем name)
CREATE INDEX idx_users_name ON users(name);
-- Поиск по названиям и годам выпуска фильмов
CREATE INDEX idx_movies_title_year ON movies(title, year);