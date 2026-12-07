# FAST

FAST is a simple web application built with PHP and MySQL. It includes user authentication, role management, activity tracking, statistics and reports.

The application was built using plain PHP, without a backend framework, with a focus on clean code, separation of responsibilities and a simple architecture.

## Tech Stack

**Backend**
- PHP 8.3
- MySQL 8.4
- PDO
- Phinx (database migrations)
- Composer

**Frontend**
- HTML5
- CSS / Bootstrap 5
- Vanilla JavaScript
- Chart.js

**Infrastructure**
- Docker
- Docker Compose
- Nginx

## Features

- User registration and login
- Session-based authentication
- Role-based access control (Admin / User)
- CSRF protection
- User management and role changes
- Activity logging
- Admin statistics with date and activity filters
- Activity reports with charts and daily breakdown
- File download functionality

## Requirements

Before running the application, make sure you have:

- Docker Desktop
- Docker Compose

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/reasta/fast-app.git
cd fast-app
```

### 2. Configure environment variables

Copy the example environment file:

**Windows (PowerShell):**
```powershell
Copy-Item .env.example .env
```

**Linux / macOS:**
```bash
cp .env.example .env
```

Update the `.env` file with your local configuration.

Make sure to configure the database credentials and initial admin account:

```env
APP_PORT=8080

MYSQL_ROOT_PASSWORD=change_this_root_password
MYSQL_DATABASE=interview_app
MYSQL_USER=app_user
MYSQL_PASSWORD=change_this_app_password
MYSQL_PORT=3307

SESSION_SECURE=false

ADMIN_EMAIL=admin@fastcorp.local
ADMIN_PASSWORD=Fast@dm1n
```

Use the same database credentials in the backend configuration.

### 3. Build and start containers

```bash
docker compose up -d --build
```

Check running containers:

```bash
docker compose ps
```

### 4. Install PHP dependencies

```bash
docker compose exec backend composer install
```

### 5. Run database

```bash
docker compose exec backend vendor/bin/phinx migrate
```

### 6. Create the initial admin account

Run the database seed:

```bash
docker compose exec backend vendor/bin/phinx seed:run
```

The initial admin account is created using `ADMIN_EMAIL` and `ADMIN_PASSWORD` from the environment configuration.

### 7. Open the application

Open the application in your browser:

```text
http://localhost:8080/
```

The exact port may depend on the Docker Compose configuration.

You can now log in using the admin credentials configured in `.env`.

### 8. Run tests

Run the complete suite:

```bash
docker compose exec backend vendor/bin/phpunit tests
```

## Database

The application uses MySQL 8.4.

Database schema changes are managed through Phinx migrations.

To create a new migration:

```bash
docker compose exec backend vendor/bin/phinx create CreateExampleTable
```

Run pending migrations:

```bash
docker compose exec backend vendor/bin/phinx migrate
```

Check migration status:

```bash
docker compose exec backend vendor/bin/phinx status
```

Run database seeds:

```bash
docker compose exec backend vendor/bin/phinx seed:run
```

## API Endpoints

All API endpoints use the `/api` prefix and return JSON responses.

### Authentication

| Method | Endpoint | Description | Access |
|---|---|---|---|
| GET | `/api/auth/csrf` | Get CSRF token | Public |
| POST | `/api/auth/register` | Register a new user | Public |
| POST | `/api/auth/login` | Log in | Public |
| POST | `/api/auth/logout` | Log out | Authenticated |
| GET | `/api/auth/me` | Get current authentication status | Public |

### Pages and Activities

| Method | Endpoint | Description | Access |
|---|---|---|---|
| GET | `/api/pages/a/view` | Log Page A view | Authenticated |
| POST | `/api/pages/a/buy-cow` | Log Buy a Cow button click | Authenticated |
| GET | `/api/pages/b/view` | Log Page B view | Authenticated |
| GET | `/api/pages/b/download` | Download demo file | Authenticated |

### Administration

| Method | Endpoint | Description | Access |
|---|---|---|---|
| GET | `/api/admin/users` | Get all users | Admin |
| PATCH | `/api/admin/users/{id}/role` | Change user role | Admin |
| GET | `/api/admin/statistics` | Get activity statistics | Admin |
| GET | `/api/admin/reports` | Get activity reports | Admin |

### Reports Filters

The reports endpoint supports optional date filters:

```text
GET /api/admin/reports?date_from=2026-11-01&date_to=2026-12-01
```

The statistics endpoint also supports filtering and pagination, including date range, user, action and page parameters.

### Authentication and Security

The application uses PHP sessions for authentication.

- Session cookies are configured with `HttpOnly`, `SameSite` and `Secure` settings.
- Session IDs are regenerated after successful login.
- CSRF tokens are required for state-changing requests.
- Admin endpoints are protected by authentication and role middleware.
- User roles are checked against the database on authenticated requests.

## Project Structure

```text
fast-app/
├── backend/
│   ├── public/
│   ├── filestorage/
│   │   └── downloads/
│   ├── src/
│   │   ├── Controllers/
│   │   ├── Core/
│   │   ├── Enums/
│   │   ├── Exceptions/
│   │   ├── Middleware/
│   │   ├── Models/
│   │   ├── Repositories/
│   │   ├── Routes/
│   │   └── Services/
│   ├── tests/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeds/
│   └── composer.json
├── frontend/
│   ├── admin/
│   ├── assets/
│   │   ├── css/
│   │   └── js/
│   ├── pages/
│   ├── partials/
│   ├── index.html
│   └── register.html
├── docker/
│   └── nginx/
├── docker-compose.yml
├── .env.example
└── README.md
```

## Stopping the Application

Stop containers:

```bash
docker compose down
```

Stop containers and remove database volumes:

```bash
docker compose down -v
```

**Warning:** The second command permanently removes the database volume and all stored database data.

---

## Notes

- The `.env` file contains local configuration and should not be committed.
- Use `.env.example` as a reference for required environment variables.
- The initial admin account is created through database seeding.
- The demo download file is placed in `backend/filestorage/downloads/muuu.exe`. It is intentionally committed to the repository. It is a small placeholder file provided to make testing the download functionality easier. File is executable, and opens a console and writes "MUUU".
