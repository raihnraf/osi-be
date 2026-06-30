# Employee Management API

Laravel 11 API backend for a simple Employee Management System.

## Features

- Laravel Sanctum authentication
- Employee listing with search, filters, pagination, and safe sorting
- Employee CSV export with streamed chunked output
- Optional employee CRUD endpoints
- UUID primary keys
- Normalized `departments` master data
- Audit fields via `created_by` and `updated_by`
- Soft deletes for employees
- OpenAPI contract via `openapi.yaml`
- Policy-based authorization hooks for employees and departments
- Simple RBAC roles: `admin`, `hr`, `viewer`
- Pest feature tests

## Tech Stack

- PHP 8.2+
- Laravel 11
- Laravel Sanctum
- MySQL 8+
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

- OpenAPI spec: `openapi.yaml`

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
php artisan migrate --seed
```

This seeds:

- default departments
- sample employees
- default admin user

Default login:

- Email: `admin@example.com`
- Password: `password`
- Role: `admin`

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
    "email": "admin@example.com",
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
    "user": {
      "id": "3f0b4d43-3d22-4a8f-9d9a-8eec4ea2cc0e",
      "name": "HR Admin",
      "email": "admin@example.com"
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
  "links": {},
  "meta": {}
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

### Test environment

Tests read from `.env.testing`.

Default testing config expects MySQL to be available on port `3308`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3308
DB_DATABASE=employee_management_test
DB_USERNAME=app
DB_PASSWORD=app
```

### Example test database with Docker

```bash
docker run -d --name employee-management-test-mysql -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=employee_management_test -p 3308:3306 mysql:8.0
docker exec employee-management-test-mysql mysql -uroot -proot -e "CREATE USER IF NOT EXISTS 'app'@'%' IDENTIFIED BY 'app'; GRANT ALL PRIVILEGES ON employee_management_test.* TO 'app'@'%'; FLUSH PRIVILEGES;"
```

### Run the test suite

```bash
php artisan migrate:fresh --seed --env=testing
php artisan test
```

### Run code style checks

```bash
./vendor/bin/pint --test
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
php artisan migrate
php artisan db:seed
php artisan test
./vendor/bin/pest
```

## Notes

- Employee records use soft deletes.
- All employee endpoints require `Authorization: Bearer <token>`.
- The API uses UUIDs instead of auto-increment IDs.
- Query sorting is allowlisted to reduce injection risk.
- Validation failures return standard Laravel `422` JSON responses.
