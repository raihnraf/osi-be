# Submission Checklist

Use this checklist before packaging or pushing the final submission.

## What Reviewers Need

- Primary local workflow: `composer install`, `php artisan key:generate`, `composer quality`
- Optional container workflow: `docker compose up -d --build`
- Default demo login after seeding: `admin@ptouji.co.id` / `password`
- Optional sender message template: `docs/submission-note.md`

## Quality Gate

Run:

```bash
composer quality
```

If local PHP does not include `pdo_sqlite`, use Docker for the test step.

## Do Not Include In Final Submission

- `.env`
- `.env.testing`
- `vendor/`
- `.php_ext/`
- `node_modules/`
- `storage/logs/*.log`
- `bootstrap/cache/*.php`
- local SQLite databases

## Detected In This Workspace

These local artifacts are currently present in this checkout and should be excluded from the final repo or zip:

- `.env`
- `.env.testing`
- `vendor/`
- `.php_ext/`
- `database/database.sqlite`
- `storage/logs/laravel.log`
- `bootstrap/cache/packages.php`
- `bootstrap/cache/services.php`

These placeholder files are fine to keep:

- `bootstrap/cache/.gitignore`
- `storage/logs/.gitignore`
- `database/.gitignore`

## Repo Expectations

- README explains local-first setup and Docker as optional.
- CI exists for tests, Pint, and PHPStan.
- API contract files are present in `docs/`.
- Feature tests cover auth, departments, employee listing, CRUD, and CSV export.
