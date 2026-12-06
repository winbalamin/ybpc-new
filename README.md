# YBPC AGM Registration

Laravel 12 rewrite of the shareholder AGM registration app. Public shareholders look up their NRC and submit contact details, NRC photos, and the eight meeting votes. Admins review the list, mark a row as checked, reset a registration, export the table, and change their password.

## Requirements

- PHP 8.2+
- MySQL or MariaDB
- Composer

## Setup

```bash
cd laravel
composer install
copy .env.example .env
php artisan key:generate
```

Set the database in `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ybpc
DB_USERNAME=root
DB_PASSWORD=
```

Create the database, then migrate. If the legacy `agm` database is on the same MySQL server, seeding copies its shareholders and admin users. Existing passwords stay the same.

```bash
php artisan migrate --seed
php artisan serve
```

- Registration: http://127.0.0.1:8000
- Admin: http://127.0.0.1:8000/admin/login

If the legacy database is not available, seeding creates `admin` / `password`.

NRC photos are stored in `storage/app/private/nrc` and are only served to a signed-in admin.
