# Submission Note Template

Hi,

Please find my Employee Management System backend submission attached.

Summary:

- Stack: Laravel 11 API with Sanctum authentication
- Core features: employee listing with search, pagination, CSV export, and supporting CRUD endpoints
- Quality checks: feature tests, Pint, PHPStan, Docker support, and OpenAPI/Postman docs

Recommended review path:

```bash
composer install
cp .env.example .env
php artisan key:generate
composer quality
```

If your local PHP build does not include `pdo_sqlite`, an optional Docker path is documented in `README.md`.

Demo credentials after seeding:

- Email: `admin@ptouji.co.id`
- Password: `password`

Thank you for your time.
