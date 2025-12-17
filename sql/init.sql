-- Creer la base de donnees si elle n'existe pas
CREATE DATABASE IF NOT EXISTS tasks_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE tasks_db;

-- Creer la table des taches
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    completed BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_completed (completed),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserer des donnees de test (optionnel)
INSERT INTO tasks (title, completed) VALUES
    ('Apprendre Docker', true),
    ('Configurer MySQL', true),
    ('Deployer sur Render', false),
    ('Ajouter phpMyAdmin', false);
