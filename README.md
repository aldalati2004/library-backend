# library-backend

Library Management and Borrowing System — Laravel REST API for Flutter

## Local setup

Use PHP 8.5 and Node 22. For a new installation, check that the database
settings point to a dedicated local database before running `composer setup`. The
default example uses SQLite. Setup keeps an existing application key, runs
pending migrations and seeds permissions and new roles. It preserves existing
role grants and user assignments. Review any pre-existing roles separately.

To create the optional local admin, set `LIBRARY_ADMIN_PASSWORD` in your
private local environment, then run `php artisan db:seed --class=UserSeeder`.
Keep credentials out of Git. Configure [SMTP](docs/registration-email-otp.md)
for email verification and run `php artisan queue:work` for password recovery
when using the database queue.
