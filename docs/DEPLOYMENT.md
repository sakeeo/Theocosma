# Production Deployment Guide

This guide covers deploying **Laravel Company Profile CMS** safely to production.

## 1. Environment Configuration (`.env`)

Ensure the following production values are set:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=company_cms
DB_USERNAME=cms_user
DB_PASSWORD=strong-secret-password

CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

MAIL_MAILER=smtp
MAIL_FROM_ADDRESS="no-reply@your-domain.com"
```

## 2. Build & Optimize Commands

Run during every release:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan queue:restart
```

## 3. Queue Worker (Supervisor)

Configure Supervisor (`/etc/supervisor/conf.d/company-cms-worker.conf`):

```ini
[program:company-cms-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/company-cms/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/company-cms/storage/logs/worker.log
stopwaitsecs=3600
```

## 4. Cron Scheduler

Add a single cron entry for `www-data`:

```cron
* * * * * cd /var/www/company-cms && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled daily tasks:
- `01:00` — `backup:clean`
- `01:30` — `backup:run` (DB dump + `storage/app/public`)
- `02:00` — `GenerateSitemapJob`

## 5. Nginx & PHP-FPM Security Hardening

1. **Block PHP execution inside uploaded media storage (`storage/`):**

```nginx
location ^~ /storage/ {
    location ~* \.(php|phtml|phar)$ {
        deny all;
        return 403;
    }
    try_files $uri =404;
    expires 30d;
    add_header Cache-Control "public, immutable";
}
```

2. **Enforce HTTPS (HSTS)** at the reverse proxy/load balancer:

```nginx
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
```

3. **Do NOT create a static `public/robots.txt`** — `/robots.txt` and `/sitemap.xml` are served dynamically by Laravel.

## 6. Post-Deployment Verification

- Verify `GET /`, `GET /blog`, `GET /sitemap.xml`, and `GET /robots.txt` return `200 OK`.
- Verify `GET /non-existent-page` renders the custom `404` page without stack traces.
- Verify `X-Frame-Options`, `X-Content-Type-Options`, and `Referrer-Policy` headers are present.
- Run `php artisan backup:run --only-db` once to confirm `mysqldump` and backup disk permissions work.
