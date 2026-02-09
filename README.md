# Kanban Task Manager

A full-featured Kanban board application built with **Symfony 8** and **Stimulus**. Create boards, organize tasks into columns, and drag-and-drop cards between stages to manage your workflow.

## Features

- **User Authentication** - Registration, login/logout with secure session-based auth
- **Board Management** - Create, edit, and delete personal Kanban boards
- **Customizable Columns** - Add color-coded columns (e.g., To Do, In Progress, Done) with ordering
- **Task Cards** - Create tasks with title, description, priority levels (Low / Medium / High / Urgent), and due dates
- **Drag & Drop** - Move tasks between columns with native HTML5 drag-and-drop powered by Stimulus
- **REST API** - API endpoints for task movement and column reordering
- **Access Control** - Ownership-based authorization via Symfony Voters ensures users only access their own data
- **CSRF Protection** - All state-changing operations are protected against cross-site request forgery

## Tech Stack

| Layer       | Technology                          |
|-------------|-------------------------------------|
| Backend     | PHP 8.4+, Symfony 8.0               |
| Frontend    | Twig, Stimulus 3.2, Turbo 7.3       |
| Database    | SQLite (dev) / PostgreSQL (prod)     |
| ORM         | Doctrine ORM 3.6                     |
| Assets      | Symfony Asset Mapper                 |
| Testing     | PHPUnit 13                           |
| Containers  | Docker Compose (PostgreSQL, Mailpit) |

## Prerequisites

- PHP 8.4 or higher
- Composer
- Symfony CLI (optional, for `symfony serve`)
- Docker & Docker Compose (optional, for PostgreSQL)

## Getting Started

### 1. Clone the repository

```bash
git clone https://github.com/lucas-issayama/kanban-task-manager.git
cd kanban-task-manager
```

### 2. Install dependencies

```bash
composer install
```

### 3. Set up the database

The project uses SQLite by default, so no external database server is needed.

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

### 4. (Optional) Load demo data

```bash
php bin/console doctrine:fixtures:load
```

This creates a demo user and a sample board:

| Field    | Value              |
|----------|--------------------|
| Email    | demo@example.com   |
| Password | demo1234           |

### 5. Start the development server

```bash
symfony serve
# or
php -S localhost:8000 -t public/
```

Visit **http://localhost:8000** in your browser.

## Using Docker

A `compose.yaml` is included for running PostgreSQL and Mailpit:

```bash
docker compose up -d
```

To use PostgreSQL instead of SQLite, update the `DATABASE_URL` in `.env`:

```dotenv
DATABASE_URL="postgresql://app:!ChangeMe!@127.0.0.1:5432/app?serverVersion=16&charset=utf8"
```

## Project Structure

```
src/
├── Controller/         # Request handlers (Board, Task, Dashboard, Auth)
├── Entity/             # Doctrine entities (User, Board, BoardColumn, Task)
├── Form/               # Symfony form types
├── Repository/         # Database query builders
├── Security/Voter/     # Ownership-based access control
└── DataFixtures/       # Demo seed data

templates/              # Twig templates
assets/                 # Stimulus controllers & CSS
migrations/             # Doctrine database migrations
config/                 # Symfony configuration
```

## API Endpoints

| Method | Endpoint                     | Description                    |
|--------|------------------------------|--------------------------------|
| POST   | `/api/task/{id}/move`        | Move a task to another column  |
| POST   | `/api/column/{id}/reorder`   | Reorder tasks within a column  |

## Running Tests

```bash
php bin/phpunit
```

## License

Proprietary
