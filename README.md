# Employee Management API

Laravel 11 API backend for a simple Employee Management System.

## Reviewer Quick Start

### Local-first path

```bash
composer install
cp .env.example .env
php artisan key:generate
composer quality
```

Use this path when local PHP already has the required extensions, especially `pdo_sqlite`.

### Docker path

```bash
docker compose up -d --build
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app composer quality
```

Use this path when you want a reproducible MySQL-backed runtime or your local PHP build is missing `pdo_sqlite`.

## Features

- Laravel Sanctum authentication
- Employee listing with search, filters, pagination, and safe sorting
- Employee CSV export with streamed chunked output
- Optional employee CRUD endpoints
- UUID primary keys
- Normalized `departments` master data
- Audit fields via `created_by` and `updated_by`
- Soft deletes for employees
- OpenAPI contract via `docs/openapi.json`
- Policy-based authorization hooks for employees and departments
- Simple RBAC roles: `admin`, `hr`, `viewer`
- Expiring Sanctum tokens with explicit `expires_at` in login responses
- Pest feature tests

## Implementation Notes

This project keeps the requirement scope small while still aiming for maintainability, predictable API behavior, and reviewer ergonomics.

### 1. Action/Service Layer Pattern
To prevent controllers from becoming bloated with business and database logic:
- Controllers only handle HTTP concerns (request validation, resource formatting, status codes).
- Business operations and query logic are decoupled into dedicated Action classes (e.g., `ListEmployeesAction`, `ExportEmployeesCsvAction`, `UpsertEmployeeAction`).
- Allows shared query logic between standard pagination listing and CSV export, keeping behavior dry and consistent.

### 2. High-Performance, Memory-Safe CSV Streaming
The CSV export endpoint is designed to avoid unnecessary memory spikes:
- Bypasses Eloquent model hydration entirely by using `toBase()` to get raw database objects.
- Streams the output directly using Symfony's `StreamedResponse`.
- Leverages Database Cursor Generators with `lazy()` to load database cursor results sequentially in small chunks, rather than loading the entire table into PHP memory.
- Performs database-level joins for department details rather than lazy-loading relations or running N+1 queries.

### 3. Schema Design & Query Performance
- **3NF Normalization**: Clean master-detail relation between `employees` and `departments`.
- **UUID Identifiers**: Uses UUIDv4 globally to prevent sequential primary key leakage and enumeration attacks.
- **Advanced Indexing**: Custom database indexes are set on exact-match filters (`is_active`), search queries (`first_name`, `last_name`), and a composite index on `['department_id', 'is_active']` to optimize combined filters.
- **Auditability**: Explicit tracking of data changes through `created_by` and `updated_by` columns linked to users.

### 4. Exception Mapping
A central error handler is configured in `bootstrap/app.php` to capture exceptions:
- **Graceful API Mappings**: Catches authentication, authorization, validation, and route-model binding errors, returning predictable JSON responses with appropriate HTTP status codes.
- **Conflict Handling**: Database-level unique key races are translated into `409 Conflict` instead of leaking through as generic `500` errors.
- **Database Leak Mitigation**: In production (`APP_DEBUG=false`), raw SQL `QueryException` errors are intercepted and replaced with standard messages, keeping internal details secure from clients.

### 5. Policy-Based RBAC
- Role permissions (`admin`, `hr`, `viewer`) are enforced using Laravel Policies (`EmployeePolicy`, `DepartmentPolicy`) mapped to controller authorization hooks (`authorizeResource`), keeping routing definitions clean.

## Setup Strategy

- Local development and CI should work without Docker.
- Automated tests use in-memory SQLite via `phpunit.xml`, so `php artisan test` works from a normal checkout when `pdo_sqlite` is enabled.
- Docker is included as an optional reviewer convenience for running the app with MySQL.

## Tech Stack

- PHP 8.4+
- Laravel 11
- Laravel Sanctum
- MySQL 8+ for runtime parity
- SQLite in-memory for automated tests
- Pest

## API Endpoints

### Auth

- `POST /api/login`
- `GET /api/me`
- `POST /api/logout`

### Employees

- `GET /api/employees`
- `GET /api/employees/export`
- `POST /api/employees`
- `GET /api/employees/{id}`
- `PUT /api/employees/{id}`
- `DELETE /api/employees/{id}`

### Departments

- `GET /api/departments`
- `POST /api/departments`
- `GET /api/departments/{id}`
- `PUT /api/departments/{id}`
- `DELETE /api/departments/{id}`

## API Contract

- OpenAPI spec: `docs/openapi.json`

## Submission Notes

- The primary reviewer path is local-first: `composer install`, `php artisan key:generate`, `composer quality`.
- Docker is included as an optional convenience path, not as a hard requirement.
- A final packaging checklist is included in `docs/submission-checklist.md`.

## Docker Setup

Optional. Recommended when you want a reproducible app runtime with MySQL and no local PHP/MySQL setup.

### 1. Start the containers

```bash
docker compose up -d --build
```

This starts:

- Laravel API at `http://127.0.0.1:8000`
- MySQL 8 inside the Docker Compose network
- an additional `employee_management_test` database for automated tests

### 2. Run migrations and seed demo data

```bash
docker compose exec app php artisan migrate:fresh --seed
```

This seeds:

- default departments
- 50 sample employees
- default admin user

Default login:

- Email: `admin@ptouji.co.id`
- Password: `password`
- Role: `admin`
- Token TTL: `8 hours`

### 3. Run verification commands

```bash
docker compose exec app composer test
docker compose exec app composer lint
docker compose exec app composer analyse
```

## Local Setup

### 1. Install dependencies

```bash
composer install
```

### 2. Create environment file

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Configure the database

Update `.env` with your local MySQL credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=employee_management
DB_USERNAME=root
DB_PASSWORD=
```

Recommended supporting settings:

```env
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
CACHE_STORE=file
```

### 4. Create the database

Example using MySQL CLI:

```bash
mysql -u root -p -e "CREATE DATABASE employee_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5. Run migrations and seeders

```bash
php artisan migrate:fresh --seed
```

This seeds:

- default departments
- sample employees
- default admin user

Default login:

- Email: `admin@ptouji.co.id`
- Password: `password`
- Role: `admin`
- Token TTL: `8 hours`

### 6. Run local verification

```bash
composer test
composer lint
composer analyse
```

Notes:

- `composer test` uses in-memory SQLite, so it does not require Docker or a local MySQL server.
- The application itself still targets MySQL for normal runtime usage.

## Roles

- `admin`: full access across auth, departments, employees, and export
- `hr`: full employee and department management
- `viewer`: read-only employee access without department management or CSV export

## Running the API

```bash
php artisan serve
```

Default base URL:

```text
http://127.0.0.1:8000
```

## Quick Usage

### 1. Login

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@ptouji.co.id",
    "password": "password"
  }'
```

Example response:

```json
{
  "message": "Login successful",
  "data": {
    "token": "1|example_token_value",
    "token_type": "Bearer",
    "expires_at": "2026-07-01T16:00:00.000000Z",
    "user": {
      "id": "3f0b4d43-3d22-4a8f-9d9a-8eec4ea2cc0e",
      "name": "Budi Santoso",
      "email": "admin@ptouji.co.id",
      "role": "admin"
    }
  }
}
```

### 2. List employees

```bash
curl "http://127.0.0.1:8000/api/employees?search=Alicia&per_page=10&sort=created_at&direction=desc" \
  -H "Authorization: Bearer <token>"
```

Example response:

```json
{
  "message": "Employees fetched successfully",
  "data": [
    {
      "id": "590f2b5f-659d-4602-a85c-b43c81ac3651",
      "employee_code": "EMP-99999",
      "first_name": "Alicia",
      "last_name": "Stone",
      "full_name": "Alicia Stone",
      "email": "alicia@example.com",
      "phone": "081234567890",
      "position": "Backend Engineer",
      "is_active": true,
      "department": {
        "id": "4eb7ba30-df43-43d8-ac91-e7832800fc89",
        "code": "IT",
        "name": "Information Technology"
      },
      "created_at": "2026-06-30T07:00:00.000000Z",
      "updated_at": "2026-06-30T07:00:00.000000Z"
    }
  ],
  "links": {
    "first": "http://127.0.0.1:8000/api/employees?page=1",
    "last": "http://127.0.0.1:8000/api/employees?page=5",
    "prev": null,
    "next": "http://127.0.0.1:8000/api/employees?page=2"
  },
  "meta": {
    "current_page": 1,
    "per_page": 10,
    "total": 50
  }
}
```

### 3. Create an employee

```bash
curl -X POST http://127.0.0.1:8000/api/employees \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{
    "employee_code": "EMP-90001",
    "first_name": "Ayu",
    "last_name": "Pratama",
    "email": "ayu.pratama@example.com",
    "phone": "081234567890",
    "department_id": "<department_uuid>",
    "position": "Backend Engineer",
    "is_active": true
  }'
```

### 4. Export CSV

```bash
curl "http://127.0.0.1:8000/api/employees/export?is_active=1" \
  -H "Authorization: Bearer <token>" \
  -o employees.csv
```

## Testing

The project includes Pest feature tests.

### Recommended path

Run the default test suite directly from the host:

```bash
composer test
```

This path is intentionally Docker-optional and uses in-memory SQLite for fast feedback.

If your local PHP build does not include `pdo_sqlite`, use the Docker path instead.

### Runtime parity note

The running application targets MySQL, but the automated test suite is intentionally SQLite-backed. This repo does not ship a separate MySQL test profile; `php artisan test` and `composer test` use the SQLite settings defined in `phpunit.xml`.

If you want runtime parity with the deployed app behavior, use Docker to run the application itself on MySQL:

```bash
docker compose up -d --build
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app composer quality
```

An optional `.env.testing.example` file is included as a starting point if you want to create a separate MySQL-backed test setup for your own local experiments.

### Run code style checks

```bash
composer lint
```

### Run static analysis

```bash
composer analyse
```

## CSV Export

The export endpoint returns a streamed CSV response and writes rows in chunks to keep memory usage bounded.

Example:

```text
GET /api/employees/export?search=Alicia&department_id={uuid}&is_active=1
```

## Search and Filters

`GET /api/employees` supports:

- `search`
- `department_id`
- `is_active`
- `per_page`
- `page`
- `sort`
- `direction`

Allowed sort fields:

- `employee_code`
- `first_name`
- `email`
- `created_at`

## API Documentation Files

Machine-readable API docs are included in `docs/`:

- `docs/postman_collection.json`
- `docs/openapi.json`

## Useful Commands

```bash
php artisan route:list
php artisan migrate:fresh --seed
php artisan db:seed
composer test
composer lint
composer analyse
composer quality
```

## Notes

- Employee records use soft deletes.
- All employee endpoints require `Authorization: Bearer <token>`.
- Login tokens expire after `8 hours` by default. Override via `SANCTUM_TOKEN_EXPIRATION` in minutes.
- The API uses UUIDs instead of auto-increment IDs.
- Query sorting is allowlisted to reduce injection risk.
- Validation failures return standard Laravel `422` JSON responses.
