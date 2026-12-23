# TAVHS Learning Management System

Module Learning, Quiz and Grading in one system: one Laravel 13 API (`backend/`), one Next.js 16 app
(`frontend/`), one login, and the same `tavhs` database (MariaDB/MySQL).

## Run

    powershell -ExecutionPolicy Bypass -File .\start.ps1

Then open http://localhost:3000. Close the old Module Learning app first: it uses the same ports (3000 and 8000).

## First-time setup on another computer

1. Create the database: `CREATE DATABASE tavhs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. In `backend/`: `composer install`, copy `.env.example` to `.env`, `php artisan key:generate`,
   `php artisan migrate --seed`
3. Optional sample lessons and quizzes: `php artisan db:seed --class=DemoSeeder`
4. In `frontend/`: `npm install`
5. PHP needs `upload_max_filesize` and `post_max_size` of at least 21M (XAMPP's default is 40M).

Before real use: set `SEED_STAFF_PASSWORD` before seeding, do not run `DemoSeeder`, set `APP_ENV=production` and
`APP_DEBUG=false`, serve over HTTPS with `SESSION_SECURE_COOKIE=true`, and list the real frontend domain in
`SANCTUM_STATEFUL_DOMAINS`.

## What each role can use

| Role | Lessons | Quizzes | Grades |
|---|---|---|---|
| Student | reads lessons of own grade level | takes quizzes, sees released results | sees published grades |
| Teacher | posts lessons, picks subjects and sections | creates quizzes, checks essays, releases results | class records, components, publishing |
| Head Teacher | monitors and comments on own subject | reviews quizzes of own subject | **no access** |
| Principal | monitors and comments | monitors and comments | grade reports |

The Principal also manages Head Teachers and the school year.

## Database

The migrations are the ones from the three original systems, unchanged, so an existing `tavhs` database needs no
changes. `migrate:fresh`, `migrate:reset` and `db:wipe` are blocked on it. Keep them blocked.

Lesson PDFs are stored in `backend/storage/app/private/lessons`. Back it up together with the database.

Check the transmutation table in `backend/config/school.php` and the component weights against the DepEd order
your school currently follows.

## Tests

    cd backend; php artisan test     # the rules of all three workflows (runs on in-memory SQLite)
    cd frontend; npm run build
