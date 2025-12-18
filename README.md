# Projet PHP - Application de Gestion de Taches

## Enonce du projet

### Activite 4 - Deploiement d'une application PHP sur un PaaS

### Presentation de Render

Une PaaS est l'un des trois modeles de services du cloud computing. Elle fournit
une plateforme de developpement et de deploiement qui libere les utilisateurs
de l'operation quotidienne des serveurs.

Render est une entreprise independante fondee en 2018. Elle fournit une
alternative moderne a Heroku avec une approche simplifiee du deploiement et de
la gestion d'applications.

Services proposes :
- Calcul : applications web, API, services background (workers), jobs planifies.
- Donnees : bases de donnees PostgreSQL et Redis managees.
- Stockage et fichiers : stockage d'objets pour fichiers statiques et medias.
- Certificats et securite : certificats SSL gratuits, monitoring, bonnes pratiques.

Plans de facturation :
- Free : projets personnels, tests, prototypes (PoC / MVP).
- Starter : petites applications et services a usage limite.
- Standard / Pro : applications en production avec plus de performance.
- Enterprise : fonctionnalites avancees et support dedie.

Modalites de deploiement :
- Render empaquette l'application dans un conteneur.
- Formes de services : Web (accessible Internet) ou Background workers.
- Add-ons pour etendre les fonctionnalites (logs, securite, auth, etc).

### Prerequis

- Un compte Render gratuit : https://dashboard.render.com/register
- La CLI Render : `curl -fsSL https://cdn.render.com/cli/install.sh | bash`
- Git installe et configure : `sudo apt install git-all`
- Configurer l'email Git : `git config --global user.email johndoe@example.com`
- PHP installe localement : `sudo apt-get install php`
- Composer installe localement : `sudo apt install composer`

### Installation et deploiement

Suivez les etapes officielles de Render :
https://render.com/docs/your-first-deploy

Note : l'application lit le fichier `.env` (si present) pour definir les
variables DB_* et PHP_* en local.

## Structure du Projet

```
my-php-app/
|-- public/
|   |-- index.php
|   |-- style.css
|   `-- .htaccess
|-- src/
|   |-- Task.php
|   `-- Database.php
|-- sql/
|   `-- init.sql
|-- composer.json
|-- Dockerfile
|-- docker-entrypoint.sh
|-- .dockerignore
|-- .env
|-- docker-compose.yml
|-- render.yaml
`-- README.md
```

## Fichier 1: `composer.json`

```json
{
    "name": "monapp/tasks-manager",
    "description": "Application de gestion de taches avec MySQL",
    "type": "project",
    "require": {
        "php": "^8.0",
        "ext-pdo": "*",
        "ext-pdo_mysql": "*"
    },
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

## Fichier 2: `public/index.php`

```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Database;

session_start();

// Connexion a la base de donnees
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    die("Erreur de connexion a la base de donnees : " . $e->getMessage());
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $taskTitle = trim($_POST['task'] ?? '');
        if ($taskTitle !== '') {
            $taskTitle = substr($taskTitle, 0, 255);
            $stmt = $pdo->prepare("INSERT INTO tasks (title, created_at) VALUES (?, CURRENT_TIMESTAMP)");
            $stmt->execute([$taskTitle]);
        }
    } elseif ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
        }
    } elseif ($action === 'toggle') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare("UPDATE tasks SET completed = NOT completed WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    header('Location: /');
    exit;
}

// Recuperer toutes les taches
$stmt = $pdo->query("SELECT * FROM tasks ORDER BY created_at DESC");
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculer les statistiques
$totalTasks = count($tasks);
$completedTasks = count(array_filter($tasks, fn($t) => (bool) $t['completed']));
$pendingTasks = $totalTasks - $completedTasks;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionnaire de Taches - MySQL</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Gestionnaire de Taches</h1>
        <p class="subtitle">Powered by MySQL Database</p>

        <form method="POST" class="add-form">
            <input type="hidden" name="action" value="add">
            <input type="text" name="task" placeholder="Nouvelle tache..." required>
            <button type="submit">Ajouter</button>
        </form>

        <div class="tasks-list">
            <?php if (empty($tasks)): ?>
                <p class="empty">Aucune tache. Ajoutez-en une !</p>
            <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                    <div class="task-item <?= $task['completed'] ? 'completed' : '' ?>">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $task['id'] ?>">
                            <button type="submit" class="toggle-btn">
                                <?= $task['completed'] ? 'x' : 'o' ?>
                            </button>
                        </form>

                        <span class="task-text"><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <small class="task-date"><?= date('d/m/Y H:i', strtotime($task['created_at'])) ?></small>

                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $task['id'] ?>">
                            <button type="submit" class="delete-btn">Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="stats">
            <p>Total: <?= $totalTasks ?> |
               Completees: <?= $completedTasks ?> |
               En cours: <?= $pendingTasks ?>
            </p>
        </div>
    </div>
</body>
</html>
```

## Fichier 3: `public/style.css`

```css
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    padding: 20px;
}

.container {
    max-width: 600px;
    margin: 0 auto;
    background: white;
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

h1 {
    text-align: center;
    color: #333;
    margin-bottom: 10px;
    font-size: 2em;
}

.subtitle {
    text-align: center;
    color: #667eea;
    margin-bottom: 30px;
    font-size: 0.9em;
    font-weight: 600;
}

.add-form {
    display: flex;
    gap: 10px;
    margin-bottom: 30px;
}

.add-form input[type="text"] {
    flex: 1;
    padding: 15px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 16px;
    transition: border-color 0.3s;
}

.add-form input[type="text"]:focus {
    outline: none;
    border-color: #667eea;
}

.add-form button {
    padding: 15px 30px;
    background: #667eea;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    cursor: pointer;
    transition: background 0.3s;
}

.add-form button:hover {
    background: #5568d3;
}

.tasks-list {
    margin-bottom: 20px;
}

.task-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 10px;
    margin-bottom: 10px;
    transition: all 0.3s;
}

.task-item:hover {
    background: #e9ecef;
    transform: translateX(5px);
}

.task-item.completed {
    opacity: 0.6;
}

.task-item.completed .task-text {
    text-decoration: line-through;
    color: #999;
}

.toggle-btn {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: 2px solid #667eea;
    background: white;
    cursor: pointer;
    font-size: 16px;
    transition: all 0.3s;
}

.toggle-btn:hover {
    background: #667eea;
    color: white;
}

.task-text {
    flex: 1;
    font-size: 16px;
    color: #333;
}

.task-date {
    color: #999;
    font-size: 12px;
}

.delete-btn {
    background: none;
    border: none;
    font-size: 14px;
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.3s;
}

.delete-btn:hover {
    opacity: 1;
}

.empty {
    text-align: center;
    color: #999;
    padding: 40px;
    font-style: italic;
}

.stats {
    text-align: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    color: #666;
}
```

## Fichier 4: `src/Database.php`

```php
<?php

namespace App;

use PDO;
use PDOException;

class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    private function __construct()
    {
        self::loadEnv();

        $host = getenv('DB_HOST') ?: 'db';
        $dbname = getenv('DB_NAME') ?: 'tasks_db';
        $username = getenv('DB_USER') ?: 'tasks_user';
        $password = getenv('DB_PASSWORD') ?: 'tasks_password';
        $port = getenv('DB_PORT') ?: '3306';

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
            $this->connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new \Exception("Erreur de connexion a la base de donnees : " . $e->getMessage());
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    private static function loadEnv(): void
    {
        $envPath = dirname(__DIR__) . '/.env';
        if (!is_readable($envPath)) {
            return;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strncmp($line, '#', 1) === 0) {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $key = trim($parts[0]);
            $value = trim($parts[1]);
            if ($key === '' || getenv($key) !== false) {
                continue;
            }

            putenv($key . '=' . $value);
        }
    }

    private function __clone() {}

    public function __wakeup()
    {
        throw new \Exception("Cannot unserialize singleton");
    }
}
```

## Fichier 5: `src/Task.php`

```php
<?php

namespace App;

class Task
{
    private int $id;
    private string $title;
    private bool $completed;
    private string $createdAt;

    public function __construct(int $id, string $title, bool $completed = false, string $createdAt = '')
    {
        $this->id = $id;
        $this->title = $title;
        $this->completed = $completed;
        $this->createdAt = $createdAt ?: date('Y-m-d H:i:s');
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function isCompleted(): bool
    {
        return $this->completed;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function toggle(): void
    {
        $this->completed = !$this->completed;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'completed' => $this->completed,
            'created_at' => $this->createdAt
        ];
    }
}
```

## Fichier 6: `sql/init.sql`

```sql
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Inserer des donnees de test (optionnel)
INSERT INTO tasks (title, completed) VALUES
    ('Apprendre Docker', true),
    ('Configurer MySQL', true),
    ('Deployer sur Render', false),
    ('Ajouter phpMyAdmin', false);
```

## Fichier 7: `.env`

```env
# Configuration de la base de donnees
DB_HOST=db
DB_PORT=3306
DB_NAME=tasks_db
DB_USER=tasks_user
DB_PASSWORD=tasks_password
DB_ROOT_PASSWORD=root_password

# Configuration PHP
PHP_DISPLAY_ERRORS=On
PHP_ERROR_REPORTING=E_ALL
```

## Fichier 8: `public/.htaccess`

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

## Fichier 9: `Dockerfile`

```dockerfile
# Utiliser l'image PHP officielle avec Apache
FROM php:8.2-apache

# Installer les extensions PHP necessaires
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    && docker-php-ext-install zip pdo pdo_mysql mysqli \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Installer Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Definir le repertoire de travail
WORKDIR /var/www/html

# Copier les fichiers composer
COPY composer.json ./

# Installer les dependances PHP
RUN composer install --no-dev --optimize-autoloader --no-scripts

# Copier le reste de l'application
COPY . .

# Configurer Apache pour utiliser le dossier public
RUN sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf

# Activer mod_rewrite pour les URL propres
RUN a2enmod rewrite

# Autoriser .htaccess (rewrite)
RUN printf '%s\n' \
  '<Directory /var/www/html/public>' \
  '  AllowOverride All' \
  '  Require all granted' \
  '</Directory>' \
  > /etc/apache2/conf-available/allowoverride.conf \
  && a2enconf allowoverride

# Donner les permissions appropriees
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Exposer le port 80
EXPOSE 80

# Entrypoint pour supporter PORT dynamique (Render)
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Demarrer Apache
ENTRYPOINT ["docker-entrypoint.sh"]
```

## Fichier 10: `.dockerignore`

```
.git
.gitignore
README.md
docker-compose.yml
vendor/
.env
*.log
.DS_Store
node_modules/
```

## Fichier 11: `docker-compose.yml`

```yaml
version: '3.8'

services:
  # Service Web PHP
  web:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: php-tasks-app
    ports:
      - "8080:80"
    volumes:
      - ./public:/var/www/html/public
      - ./src:/var/www/html/src
      - ./composer.json:/var/www/html/composer.json
    environment:
      - DB_HOST=${DB_HOST}
      - DB_PORT=${DB_PORT}
      - DB_NAME=${DB_NAME}
      - DB_USER=${DB_USER}
      - DB_PASSWORD=${DB_PASSWORD}
      - PHP_DISPLAY_ERRORS=${PHP_DISPLAY_ERRORS}
      - PHP_ERROR_REPORTING=${PHP_ERROR_REPORTING}
    depends_on:
      db:
        condition: service_healthy
    restart: unless-stopped
    networks:
      - app-network

  # Service MySQL
  db:
    image: mysql:8.0
    container_name: mysql-db
    ports:
      - "3307:3306"
    environment:
      - MYSQL_ROOT_PASSWORD=${DB_ROOT_PASSWORD}
      - MYSQL_DATABASE=${DB_NAME}
      - MYSQL_USER=${DB_USER}
      - MYSQL_PASSWORD=${DB_PASSWORD}
    volumes:
      - mysql_data:/var/lib/mysql
      - ./sql/init.sql:/docker-entrypoint-initdb.d/init.sql
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "localhost", "-u", "root", "-p${DB_ROOT_PASSWORD}"]
      timeout: 20s
      retries: 10
      interval: 5s
    restart: unless-stopped
    networks:
      - app-network

  # phpMyAdmin pour gerer la base de donnees
  phpmyadmin:
    image: phpmyadmin:latest
    container_name: phpmyadmin
    ports:
      - "8081:80"
    environment:
      - PMA_HOST=db
      - PMA_PORT=${DB_PORT}
      - PMA_USER=${DB_USER}
      - PMA_PASSWORD=${DB_PASSWORD}
      - MYSQL_ROOT_PASSWORD=${DB_ROOT_PASSWORD}
    depends_on:
      - db
    restart: unless-stopped
    networks:
      - app-network

volumes:
  mysql_data:
    driver: local

networks:
  app-network:
    driver: bridge
```

## Fichier 12: `render.yaml`

```yaml
services:
  - type: web
    name: php-tasks-app
    env: docker
    dockerfilePath: ./Dockerfile
    envVars:
      - key: DB_HOST
        sync: false
      - key: DB_PORT
        value: 3306
      - key: DB_NAME
        sync: false
      - key: DB_USER
        sync: false
      - key: DB_PASSWORD
        sync: false
```

---

## Etapes de deploiement sur Render

Important : Render ne lance pas docker-compose. Le Dockerfile deploie uniquement
le service web. Pour la base de donnees, utilisez un MySQL externe (service
gere ou autre conteneur) et renseignez les variables DB_* dans Render.

### 1. Preparation Locale

```bash
# Creer le dossier du projet
mkdir my-php-app
cd my-php-app

# Creer la structure
mkdir -p public src

# Creer les fichiers (copiez le contenu ci-dessus)
# N'oubliez pas le Dockerfile, .dockerignore et docker-compose.yml
```

### 2. Tester avec Docker Localement

```bash
# Creer le dossier sql
mkdir -p sql

# Construire et lancer tous les services
docker-compose up -d

# Verifier que les conteneurs sont en cours d'execution
docker-compose ps

# Acceder aux services :
# - Application PHP : http://localhost:8080
# - phpMyAdmin : http://localhost:8081
# - MySQL : localhost:3307

# Voir les logs
docker-compose logs -f

# Logs d'un service specifique
docker-compose logs -f web
docker-compose logs -f db

# Arreter tous les services
docker-compose down

# Arreter et supprimer les volumes (base de donnees)
docker-compose down -v
```

### 3. Initialiser Git

```bash
# Initialiser le depot
git init

# Configurer Git (si pas deja fait)
git config --global user.email "votre@email.com"
git config --global user.name "Votre Nom"

# Ajouter les fichiers
git add .
git commit -m "Initial commit - Application PHP Tasks avec Docker"
```

### 4. Creer un Depot GitHub

```bash
# Creer un nouveau depot sur GitHub: https://github.com/new
# Nommez-le "php-tasks-app"

# Lier et pousser
git remote add origin https://github.com/VOTRE_USERNAME/php-tasks-app.git
git branch -M main
git push -u origin main
```

### 5. Deployer sur Render

Option A: Via le Dashboard Render (avec Docker)

1. Allez sur https://dashboard.render.com
2. Cliquez sur "New +" -> "Web Service"
3. Connectez votre depot GitHub
4. Selectionnez "php-tasks-app"
5. Configurez:
   - Name: php-tasks-app
   - Environment: Docker
   - Dockerfile Path: ./Dockerfile
   - Plan: Free
   - Env Vars: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD
6. Cliquez sur "Create Web Service"

Option B: Via le Dashboard Render (sans Docker)

1. Allez sur https://dashboard.render.com
2. Cliquez sur "New +" -> "Web Service"
3. Connectez votre depot GitHub
4. Selectionnez "php-tasks-app"
5. Configurez:
   - Name: php-tasks-app
   - Environment: PHP
   - Build Command: composer install
   - Start Command: php -S 0.0.0.0:$PORT -t public
   - Plan: Free
   - Env Vars: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD
6. Cliquez sur "Create Web Service"

Option C: Via la CLI Render

```bash
# Installer la CLI (si pas deja fait)
curl -fsSL https://cdn.render.com/cli/install.sh | bash

# Se connecter
render login

# Deployer
render deploy
```

### 6. Acceder a l'Application

Votre application sera disponible a:

```
https://php-tasks-app.onrender.com
```

---

## Verification

- Ajouter une tache
- Marquer-la comme completee
- Supprimer-la
- Verifier les statistiques

## Depannage

Erreur "composer not found":
```bash
sudo apt install composer
```

Erreur Git:
```bash
git config --global user.email "votre@email.com"
git config --global user.name "Votre Nom"
```

L'application ne demarre pas:
- Verifiez les logs dans le Dashboard Render
- Verifiez que PHP 8.0+ est installe localement

Problemes Docker:
```bash
# Verifier que Docker est installe
docker --version
docker-compose --version

# Installer Docker sur Ubuntu/Debian
sudo apt update
sudo apt install docker.io docker-compose

# Ajouter votre utilisateur au groupe docker
sudo usermod -aG docker $USER
newgrp docker

# Nettoyer les conteneurs et images
docker system prune -a
```

Port deja utilise:
```bash
# Changer le port dans docker-compose.yml
# Remplacer "8080:80" par "8081:80" ou autre port
# Remplacer "8081:80" (phpmyadmin) par "8082:80" ou autre port
```

Erreur de connexion MySQL:
```bash
# Attendre que MySQL soit completement demarre
docker-compose logs -f db

# Redemarrer les services
docker-compose restart

# Recreer les conteneurs
docker-compose down -v
docker-compose up -d
```

Les donnees disparaissent:
```bash
# Les donnees sont dans le volume Docker
# Ne pas utiliser "docker-compose down -v" si vous voulez garder les donnees
# Utiliser seulement "docker-compose down"
```

phpMyAdmin ne se connecte pas:
```bash
# Verifier que MySQL est demarre
docker-compose ps

# Verifier les logs
docker-compose logs phpmyadmin

# Utiliser les bons identifiants:
# Serveur: db
# Utilisateur: tasks_user
# Mot de passe: tasks_password
```

## Ressources

- Documentation Render: https://render.com/docs
- PHP Documentation: https://www.php.net/docs.php
# automatic-guacamole
