# Fasilitas Kota

A web application for reporting and tracking public facility issues (roads, street lights, drainage,
and so on). Built with Laravel as a practicum project.

## Features

- Public registration and login (roles: `admin`, `user`)
- Report facilities with title, description, location, category, and photo
- Edit/delete your own reports; admins can manage every report
- Category management restricted to admins
- Dashboard with summary counts and Chart.js visualizations
- Public landing page with facility statistics

## Tech stack

- PHP 8.3+ / Laravel 13
- MySQL
- Bootstrap 5 and Chart.js (CDN)

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# configure DB_* in .env, then:
php artisan migrate
php artisan storage:link
php artisan serve
```

Open http://localhost:8000.

### Admin account

Registration creates a `user`. Promote an account after registering:

```bash
php artisan tinker --execute="\App\Models\User::where('email','you@example.com')->update(['role'=>'admin']);"
```

## Tests

```bash
php artisan test
```

## Deployment

See [DEPLOYMENT.md](DEPLOYMENT.md). A pull-based deploy script is available at `deploy.sh`, and the
production environment template is `.env.production.example`.

## License

MIT
