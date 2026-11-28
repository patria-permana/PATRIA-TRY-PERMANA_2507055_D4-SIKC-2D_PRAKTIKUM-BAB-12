# Deployment Guide — Fasilitas Kota

This guide covers a production deployment on a Linux VPS (Nginx + PHP-FPM + MySQL) and the common
shared-hosting (cPanel) case.

## Requirements

- PHP **8.3+** with `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `ctype`, `json`, `tokenizer`, `xml`
- Composer 2
- MySQL 8 / MariaDB 10.6+
- Git (for the pull-based deploy script)

Node.js is **not** required: the UI loads Bootstrap and Chart.js from CDNs.

## 1. Create the database

```sql
CREATE DATABASE fasilitas_kota CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'fasilitas_kota'@'localhost' IDENTIFIED BY 'a-strong-password';
GRANT ALL PRIVILEGES ON fasilitas_kota.* TO 'fasilitas_kota'@'localhost';
FLUSH PRIVILEGES;
```

Do **not** use the MySQL `root` account for the application.

## 2. First deploy (VPS)

```bash
sudo mkdir -p /var/www && cd /var/www
git clone https://github.com/patria-permana/PATRIA-TRY-PERMANA_2507055_D4-SIKC-2D_PRAKTIKUM-BAB-12.git fasilitas-kota
cd fasilitas-kota

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

cp .env.production.example .env
# edit .env: DB credentials, APP_URL, mail settings
php artisan key:generate

php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Create the first admin account (public registration always creates `role=user`):

```bash
php artisan tinker --execute="\App\Models\User::where('email','you@example.com')->update(['role'=>'admin']);"
```

## 3. Permissions

The web server user needs write access to `storage/` and `bootstrap/cache/` only:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

## 4. Nginx

```nginx
server {
    listen 80;
    server_name fasilitaskota.id www.fasilitaskota.id;
    root /var/www/fasilitas-kota/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Then obtain a certificate (e.g. `certbot --nginx -d fasilitaskota.id`) so HTTPS is active.
Keep `SESSION_SECURE_COOKIE=true` in `.env` once HTTPS works.

## 5. Updates

```bash
cd /var/www/fasilitas-kota
./deploy.sh
```

The script enables maintenance mode, pulls `main`, installs production dependencies, runs migrations,
relinks storage, rebuilds caches, and brings the app back up.

## 6. Scheduler and queue (optional)

The app does not currently use scheduled tasks or queued jobs, but if you add them:

```cron
* * * * * cd /var/www/fasilitas-kota && php artisan schedule:run >> /dev/null 2>&1
```

Run a queue worker under systemd/supervisor with:

```bash
php artisan queue:work --tries=3 --timeout=90
```

## 7. Shared hosting (cPanel)

1. Upload the project **outside** `public_html` (e.g. `/home/user/fasilitas-kota`).
2. Point the domain's document root to `/home/user/fasilitas-kota/public`.
   If the host does not allow changing the document root, copy `public/` contents into `public_html/`
   and adjust the `require` paths in `public_html/index.php` to point to the project folder.
3. Select PHP 8.3+ in cPanel and enable `mbstring`, `pdo_mysql`, `fileinfo`.
4. Run the first-deploy commands from the cPanel Terminal (Composer is usually available).
5. Ensure `storage/` and `bootstrap/cache/` are writable.

## 8. Production checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false`
- [ ] `APP_URL` uses `https://`
- [ ] Unique `APP_KEY` generated on the server (never reuse a leaked key)
- [ ] `SESSION_SECURE_COOKIE=true` with HTTPS
- [ ] Dedicated MySQL user (no `root`)
- [ ] Old leaked credentials rotated (this repository's history previously contained a `.env`)
- [ ] `php artisan optimize` run after every config/route/view change
- [ ] Logs go to `storage/logs/` with daily rotation (`LOG_STACK=daily`)
- [ ] Backups configured for the database and `storage/app/public`

### Behind a proxy / Cloudflare

If TLS terminates at a proxy, trust it in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(at: '*'); // or a list of proxy IPs
    // ...
})
```

## 9. Troubleshooting

| Symptom | Fix |
| --- | --- |
| 500 after deploy | `tail -n 50 storage/logs/laravel.log`; usually `storage/` permissions or a missing `APP_KEY` |
| Blank page / old config | `php artisan optimize:clear && php artisan optimize` |
| Images 404 | `php artisan storage:link` |
| 419 on login | Session/cookie config; check `APP_URL`, `SESSION_DOMAIN`, HTTPS and `SESSION_SECURE_COOKIE` |
| 403 for admin pages | The account's `role` column must be `admin` |
