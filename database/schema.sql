CREATE DATABASE IF NOT EXISTS speakplan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE speakplan;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS statistics;
DROP TABLE IF EXISTS reminders;
DROP TABLE IF EXISTS attachments;
DROP TABLE IF EXISTS journals;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS planners;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS priorities;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS themes;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE themes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    slug VARCHAR(60) NOT NULL UNIQUE,
    primary_color CHAR(7) NOT NULL,
    accent_color CHAR(7) NOT NULL,
    background_color CHAR(7) NOT NULL,
    is_dark TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    email_verified_at TIMESTAMP NULL,
    password_hash VARCHAR(255) NOT NULL,
    photo_path VARCHAR(255) NULL,
    theme_id BIGINT UNSIGNED NULL,
    remember_token CHAR(64) NULL,
    email_verification_token CHAR(64) NULL,
    password_reset_token CHAR(64) NULL,
    password_reset_expires_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT users_theme_id_fk FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(90) NOT NULL,
    color CHAR(7) NOT NULL DEFAULT '#2563eb',
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT categories_user_id_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX categories_user_slug_idx (user_id, slug)
) ENGINE=InnoDB;

CREATE TABLE priorities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) NOT NULL UNIQUE,
    color CHAR(7) NOT NULL,
    rank TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE planners (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    planner_date DATE NOT NULL,
    day_notes TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT planners_user_id_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY planners_user_date_unique (user_id, planner_date)
) ENGINE=InnoDB;

CREATE TABLE tasks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    planner_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    priority_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NULL,
    duration_minutes INT UNSIGNED NOT NULL DEFAULT 30,
    due_time TIME NULL,
    status ENUM('pending', 'in_progress', 'done', 'missed') NOT NULL DEFAULT 'pending',
    notes TEXT NULL,
    link_url VARCHAR(500) NULL,
    time_spent_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    pomodoro_enabled TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT tasks_user_id_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT tasks_planner_id_fk FOREIGN KEY (planner_id) REFERENCES planners(id) ON DELETE CASCADE,
    CONSTRAINT tasks_category_id_fk FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    CONSTRAINT tasks_priority_id_fk FOREIGN KEY (priority_id) REFERENCES priorities(id) ON DELETE SET NULL,
    INDEX tasks_status_idx (status),
    INDEX tasks_due_time_idx (due_time),
    FULLTEXT KEY tasks_search_fulltext (title, description, notes)
) ENGINE=InnoDB;

CREATE TABLE attachments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    type ENUM('image', 'link', 'note') NOT NULL,
    path VARCHAR(255) NULL,
    url VARCHAR(500) NULL,
    note TEXT NULL,
    original_name VARCHAR(190) NULL,
    mime_type VARCHAR(120) NULL,
    created_at TIMESTAMP NULL,
    CONSTRAINT attachments_task_id_fk FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT attachments_user_id_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reminders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    remind_at DATETIME NOT NULL,
    type ENUM('task_start', 'timer_finished', 'missed_task', 'daily', 'end_of_day') NOT NULL,
    status ENUM('scheduled', 'sent', 'dismissed') NOT NULL DEFAULT 'scheduled',
    message VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT reminders_task_id_fk FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT reminders_user_id_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX reminders_user_time_idx (user_id, remind_at, status)
) ENGINE=InnoDB;

CREATE TABLE journals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    planner_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    body TEXT NULL,
    voice_transcript TEXT NULL,
    mood VARCHAR(50) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT journals_planner_id_fk FOREIGN KEY (planner_id) REFERENCES planners(id) ON DELETE CASCADE,
    CONSTRAINT journals_user_id_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY journals_planner_unique (planner_id)
) ENGINE=InnoDB;

CREATE TABLE statistics (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    stat_date DATE NOT NULL,
    study_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    completed_tasks INT UNSIGNED NOT NULL DEFAULT 0,
    total_tasks INT UNSIGNED NOT NULL DEFAULT 0,
    completion_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
    most_active_category VARCHAR(90) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT statistics_user_id_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY statistics_user_date_unique (user_id, stat_date)
) ENGINE=InnoDB;
