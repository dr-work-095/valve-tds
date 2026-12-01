# Production Deployment and Operations

This runbook describes the supported Ubuntu VPS deployment for ValveTDS.
It covers first-time setup, every release, tenant databases, queue workers,
scheduling, PDF rendering, backups, verification, and rollback.

## 1. Deployment architecture

| Component | Production requirement |
|---|---|
| PHP | PHP 8.3 or 8.4 with the required Laravel extensions |
| Web server | Nginx with PHP-FPM; document root must be `public/` |
| Central database | MySQL 8.0+ or MariaDB, named `tds_central` in the examples |
| Tenant databases | Separate MySQL databases named `tds_<tenant_uid>` |
| Queue | Redis 7 recommended, or the Laravel database queue on `tds_central` |
| Cache/session | Redis recommended |
| Private files | Persistent `storage/app/tenants/` volume |
| PDF renderer | Chrome/Chromium plus Spatie Browsershot |
| Background processes | Supervisor |
| Scheduled work | Laravel scheduler executed once per minute |
| HTTPS | Required |

Tenant private files must remain outside the public web root. The application
stores logos, schematics, and PDFs beneath `storage/app/tenants/<tenant_uid>/`.

## 2. Server prerequisites

Run all server setup commands as a sudo-capable deployment administrator.

```sh
sudo apt update
sudo apt upgrade -y
sudo apt install -y nginx mysql-server redis-server supervisor \
  curl unzip git nodejs npm chromium-browser fonts-noto fonts-liberation
```

On Ubuntu, install PHP 8.3/8.4 using the server's approved PHP repository or
the system package source, then install Laravel's required extensions:

```sh
sudo apt install -y \
  php8.3-cli php8.3-fpm php8.3-mysql php8.3-mbstring \
  php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-gd
```

Adjust `php8.3` to `php8.4` consistently if the server uses PHP 8.4.
Restart services after installation:

```sh
sudo systemctl enable --now nginx
sudo systemctl enable --now mysql
sudo systemctl enable --now redis-server
sudo systemctl enable --now php8.3-fpm
```

Install Composer:

```sh
cd /tmp
curl -sS https://getcomposer.org/installer -o composer-setup.php
php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php
composer --version
```

Verify the runtime:

```sh
php -v
composer --version
node --version
npm --version
chromium --version 2>/dev/null || google-chrome --version 2>/dev/null
php -m
```

Required PHP modules include `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`,
`gd`, `bcmath`, `openssl`, `session`, and `tokenizer`.

## 3. First-time server and application setup

Create an application Linux user and application directory:

```sh
sudo adduser --disabled-password --gecos "" valvetds
sudo mkdir -p /var/www/valvetds
sudo chown -R valvetds:valvetds /var/www/valvetds
sudo chmod 755 /var/www
```

Clone the reviewed release and check out the approved tag or branch:

```sh
sudo -u valvetds -H git clone <repository-url> /var/www/valvetds
cd /var/www/valvetds
sudo -u valvetds -H git checkout <approved-tag-or-commit>
```

Do not create a `.env` file from a checked-in secret. Create it on the server
with restricted permissions:

```sh
cd /var/www/valvetds
sudo -u valvetds -H cp .env.example .env
sudo chmod 640 .env
```

Generate the application key:

```sh
sudo -u valvetds -H php artisan key:generate --force
```

Set these minimum production values in `.env`:

```dotenv
APP_NAME="ValveTDS"
APP_ENV=production
APP_KEY=<generated-by-artisan>
APP_DEBUG=false
APP_URL=https://<production-domain>

CENTRAL_DB_CONNECTION=mysql
CENTRAL_DB_HOST=127.0.0.1
CENTRAL_DB_PORT=3306
CENTRAL_DB_DATABASE=tds_central
CENTRAL_DB_USERNAME=<central-app-user>
CENTRAL_DB_PASSWORD=<central-app-password>

# The queue/fallback database settings must align with the central database.
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tds_central
DB_USERNAME=<central-app-user>
DB_PASSWORD=<central-app-password>

SESSION_DRIVER=redis
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null

FILESYSTEM_DISK=local
CHROME_PATH=/usr/bin/chromium

LOG_CHANNEL=daily
LOG_LEVEL=warning
MAIL_MAILER=<production-mail-driver>
MAIL_HOST=<mail-host>
MAIL_PORT=<mail-port>
MAIL_USERNAME=<mail-user>
MAIL_PASSWORD=<mail-password>
MAIL_FROM_ADDRESS=<approved-from-address>
MAIL_FROM_NAME="ValveTDS"
```

Never commit populated `.env`, database passwords, mail credentials, or cloud
credentials. Replace the production placeholders from a secret manager or secure
server-only configuration.

### 3.1 Recommended Redis mode

Redis mode is preferred for live queue and cache reliability:

```dotenv
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
REDIS_QUEUE_CONNECTION=default
```

If Redis is unavailable, database mode can be used temporarily:

```dotenv
QUEUE_CONNECTION=database
DB_QUEUE_CONNECTION=central
DB_QUEUE_TABLE=jobs
DB_QUEUE_RETRY_AFTER=300
QUEUE_FAILED_DRIVER=database-uuids
```

Database queue mode requires the central migrations to create `jobs`,
`job_batches`, and `failed_jobs`.

## 4. Central and tenant MySQL setup

Create the central database:

```sql
CREATE DATABASE tds_central
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Create a dedicated application account. Restrict host, password, network access,
and privileges to this account.

```sql
CREATE USER 'valvetds_app'@'127.0.0.1'
  IDENTIFIED BY '<strong-random-password>';

GRANT ALL PRIVILEGES ON `tds_central`.* TO 'valvetds_app'@'127.0.0.1';
GRANT ALL PRIVILEGES ON `tds_%`.* TO 'valvetds_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

MySQL wildcard database privileges allow the tenant database manager to create
and migrate only databases matching `tds_%`. Do not grant global
administrative privileges to the application account. The exact least-privilege
grant should be validated for the selected MySQL or MariaDB release.

Verify the account before deployment:

```sh
mysql -h 127.0.0.1 -u valvetds_app -p \
  -e "SELECT 1 FROM tds_central.admins LIMIT 1;"
```

The final verification may fail until migrations create `admins`; that is
expected. Verify connectivity and database selection first.

Do not use a database root account in `.env`. Tenant database creation,
migration, and table access are performed by the configured application account
and must be tested with a disposable tenant.

## 5. Install dependencies and build assets

Use production-only Composer dependencies and the locked dependency set:

```sh
cd /var/www/valvetds
sudo -u valvetds -H composer install --no-dev --optimize-autoloader --no-interaction
sudo -u valvetds -H npm ci --ignore-scripts
sudo -u valvetds -H npm run build
```

The second npm command is intentionally run without scripts; Puppeteer may need
to download Chrome in a different path. For a server-managed Chrome,
`CHROME_PATH` controls the browser used by Browsershot.

Verify the browser and Puppeteer executable:

```sh
sudo -u valvetds -H which chromium || sudo -u valvetds -H which google-chrome
sudo -u valvetds -H chromium --no-sandbox --headless --disable-gpu \
  --screenshot=/tmp/valvetds-chrome.png about:blank
ls -l /tmp/valvetds-chrome.png
```

## 6. Configure storage and permissions

```sh
cd /var/www/valvetds
sudo mkdir -p storage/app/tenants
sudo chown -R valvetds:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} +
sudo find storage bootstrap/cache -type f -exec chmod 664 {} +
sudo -u valvetds -H php artisan storage:link
```

Nginx and queue workers must run as users that can read and write tenant private
storage. Never add `storage/app/tenants/` to `public/storage`.

## 7. Initial database migration and Super Admin

Clear stale cached configuration before the first migration:

```sh
cd /var/www/valvetds
sudo -u valvetds -H php artisan optimize:clear
sudo -u valvetds -H php artisan migrate --database=central --force
```

Migrate existing tenant databases:

```sh
sudo -u valvetds -H php artisan tenants:migrate --force --no-interaction
```

On a new server with no tenants yet, this command reports that no tenant
databases are available and succeeds without creating tenant data.

Create the initial Super Admin interactively:

```sh
sudo -u valvetds -H php artisan admin:create
```

The command prompts for name, email, password, and confirmation. It is
intentionally interactive and must not receive a password in shell history or
deployment variables. Optional smoke verification:

```sh
sudo -u valvetds -H php artisan tinker --execute \
  'App\Models\Admin::query()->count();'
```

Do not run `php artisan db:seed` unless a specific reviewed seed task is required.
Tenant databases are provisioned with `TenantDatabaseSeeder` by the provisioning
job.

## 8. Cache the production configuration

After the `.env` and first migration are correct:

```sh
cd /var/www/valvetds
sudo -u valvetds -H php artisan config:cache
sudo -u valvetds -H php artisan route:cache
sudo -u valvetds -H php artisan view:cache
sudo -u valvetds -H php artisan event:cache
sudo -u valvetds -H php artisan optimize
```

If `.env` changes, clear and rebuild caches:

```sh
sudo -u valvetds -H php artisan optimize:clear
sudo -u valvetds -H php artisan optimize
sudo -u valvetds -H php artisan queue:restart
```

## 9. Configure Nginx

Create `/etc/nginx/sites-available/valvetds`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name <production-domain>;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name <production-domain>;
    root /var/www/valvetds/public;

    ssl_certificate /etc/letsencrypt/live/<production-domain>/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/<production-domain>/privkey.pem;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    index index.php;
    charset utf-8;
    client_max_body_size 5m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt { access_log off; log_not_found off; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param HTTP_PROXY "";
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Adjust the PHP-FPM socket if PHP 8.4 is in use.

Enable HTTPS and the site:

```sh
sudo ln -s /etc/nginx/sites-available/valvetds \
  /etc/nginx/sites-enabled/valvetds
sudo nginx -t
sudo systemctl reload nginx
sudo certbot --nginx -d <production-domain> --redirect
```

## 10. Configure Supervisor

The application dispatches three operational queue types:

| Queue | Job | Recommended timeout |
|---|---|---|
| `provisioning` | Tenant database creation/migration | 270 seconds |
| `high` | Datasheet PDF generation | 60 seconds |
| `low` | Reserved scheduled/low-priority jobs | 60 seconds |
| `default` | General fallback work | 300 seconds |

Create `/etc/supervisor/conf.d/valvetds-workers.conf`:

```ini
[program:valvetds-provisioning]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php /var/www/valvetds/artisan queue:work redis --queue=provisioning --sleep=3 --tries=3 --timeout=270
directory=/var/www/valvetds
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=valvetds
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/valvetds/storage/logs/provisioning-worker.log
stopwaitsecs=300

[program:valvetds-high-low]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php /var/www/valvetds/artisan queue:work redis --queue=high,low,default --sleep=3 --tries=3 --timeout=60
directory=/var/www/valvetds
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=valvetds
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/valvetds/storage/logs/application-worker.log
stopwaitsecs=90
```

For database queue mode, replace `redis` with `database`.

Load and start the workers:

```sh
sudo chown -R valvetds:valvetds /var/www/valvetds/storage/logs
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start valvetds-provisioning:* valvetds-high-low:*
sudo supervisorctl status
```

The workers must be restarted whenever the application code changes.
`php artisan queue:restart` asks current workers to exit gracefully;
Supervisor's `autorestart=true` starts replacements with the new release.

## 11. Configure the Laravel scheduler

The application schedules `app:expire-overdue-tenants` daily at 01:00.

Install the application cron entry:

```sh
sudo -u valvetds -H crontab -e
```

Add:

```cron
* * * * * cd /var/www/valvetds && php artisan schedule:run >> /dev/null 2>&1
```

Verify the schedule:

```sh
cd /var/www/valvetds
sudo -u valvetds -H php artisan schedule:list
sudo -u valvetds -H php artisan app:expire-overdue-tenants
```

Use `onOneServer` and `withoutOverlapping` settings for scheduled work. If
multiple web servers are added, configure Redis or database cache so scheduler
locks are shared.

## 12. Every-deployment release procedure

Run this procedure only after code has passed CI and the release tag/commit has
been reviewed. Execute it from the application directory as `valvetds`.

```sh
cd /var/www/valvetds

# Optional: place the application in maintenance mode.
sudo -u valvetds -H php artisan down --secret=<temporary-private-bypass-token>

# Install the exact reviewed release.
sudo -u valvetds -H git fetch --tags --prune
sudo -u valvetds -H git checkout --detach <approved-tag-or-commit>

# Install dependencies and rebuild assets.
sudo -u valvetds -H composer install --no-dev --optimize-autoloader --no-interaction
sudo -u valvetds -H npm ci --ignore-scripts
sudo -u valvetds -H npm run build

# Clear stale caches before schema and configuration updates.
sudo -u valvetds -H php artisan optimize:clear

# Apply central database migrations.
sudo -u valvetds -H php artisan migrate --database=central --force

# Apply migrations to every existing tenant database.
sudo -u valvetds -H php artisan tenants:migrate --force --no-interaction

# Rebuild optimized caches.
sudo -u valvetds -H php artisan config:cache
sudo -u valvetds -H php artisan route:cache
sudo -u valvetds -H php artisan view:cache
sudo -u valvetds -H php artisan event:cache
sudo -u valvetds -H php artisan optimize

# Gracefully terminate old queue workers.
sudo -u valvetds -H php artisan queue:restart

# Reload the web server after a PHP-FPM or Nginx configuration change.
sudo systemctl reload nginx
sudo systemctl reload php8.3-fpm

# Bring the application back online.
sudo -u valvetds -H php artisan up
```

Do not run `npm ci --ignore-scripts` if the environment requires Puppeteer to
download its own browser. In that case, verify the downloaded browser and set
`CHROME_PATH` explicitly.

Do not run `php artisan migrate:rollback` during normal deployment. Preserve
tenant data and use the documented rollback/recovery procedure.

### 12.1 Release checklist

Before and after every deployment:

1. Confirm a database backup was completed and the backup is readable.
2. Confirm `.env` values and `APP_KEY` are unchanged unless intentionally rotated.
3. Run `php artisan migrate:status --database=central`.
4. Run `php artisan tenants:migrate --force --no-interaction`.
5. Verify `php artisan schedule:list`.
6. Verify queue workers are running.
7. Verify `/up` returns HTTP 200.
8. Verify Super Admin login and tenant login.
9. Create or retry a disposable tenant provision.
10. Generate and download a test PDF.
11. Verify tenant private files are not directly accessible under `/storage`.
12. Run the relevant Pest suite in CI.

## 13. Creating a new tenant

Tenants are created through the Super Admin or Sales portal:

1. Sign in at `/admin/login`.
2. Open `/admin/tenants/create`.
3. Enter company and Company Admin details.
4. Select a plan and submit.
5. Confirm the provisioning job is dispatched to `provisioning`.
6. Watch the tenant provisioning status on the tenant edit page.
7. Confirm a database named `tds_<tenant_uid>` is created.
8. Confirm tenant migrations complete.
9. Confirm the tenant private directories are created:
   `logos`, `schematics`, and `datasheets`.
10. Sign in to `/login` with the tenant Company Admin.

Check provisioning manually:

```sh
cd /var/www/valvetds
sudo -u valvetds -H php artisan queue:failed
sudo -u valvetds -H php artisan queue:monitor redis --queues=provisioning,high,low,default
sudo -u valvetds -H php artisan tenants:list
```

For a provisioning failure, correct the underlying database/browser/storage
configuration, then use the tenant provisioning retry action in the admin portal
or dispatch the reviewed retry command implemented for the tenant.
Do not manually change `provisioning_status` in the database.

## 14. Backups

Back up all of these components together or with matching timestamps:

1. Central database `tds_central`
2. Every tenant database matching `tds_%`
3. `storage/app/tenants/`
4. Production `.env`, if stored outside a secret manager
5. Application release tag/commit identifier

Example central and tenant database backup commands:

```sh
sudo install -d -m 700 -o valvetds -g valvetds /var/backups/valvetds
cd /var/backups/valvetds

TIMESTAMP=$(date -u +%Y%m%dT%H%M%SZ)
sudo -u valvetds -H mysqldump \
  --single-transaction --routines --triggers \
  -h 127.0.0.1 -u <backup-user> -p tds_central \
  | gzip -9 > "tds_central-${TIMESTAMP}.sql.gz"

mysql -h 127.0.0.1 -u <backup-user> -p -N \
  -e "SHOW DATABASES LIKE 'tds\_%'" |
while read DATABASE_NAME; do
  sudo -u valvetds -H mysqldump \
    --single-transaction --routines --triggers \
    -h 127.0.0.1 -u <backup-user> -p "$DATABASE_NAME" \
    | gzip -9 > "${DATABASE_NAME}-${TIMESTAMP}.sql.gz"
done
```

Use a backup account with dump/read privileges and password protected config,
not a shell argument. Encrypt and copy the output to off-site or object storage
and define retention separately:

```sh
sudo -u valvetds -H tar -czf \
  "tenant-files-${TIMESTAMP}.tar.gz" \
  -C /var/www/valvetds storage/app/tenants
```

Daily backup automation should verify:

- The backup command exits successfully.
- Central and tenant dump sizes are non-zero.
- The tenant files archive is readable.
- Encryption/upload succeeded.
- Storage and database capacity remain below alert thresholds.

A restore is not considered tested until a separate environment has been restored
and at least one tenant PDF and one tenant login are verified.

## 15. Smoke testing and monitoring

Run these checks after deployment:

```sh
curl -fSs https://<production-domain>/up
curl -I https://<production-domain>/login
curl -I https://<production-domain>/admin/login

cd /var/www/valvetds
sudo -u valvetds -H php artisan migrate:status --database=central
sudo -u valvetds -H php artisan schedule:list
sudo -u valvetds -H php artisan queue:monitor \
  redis --queues=provisioning,high,low,default
sudo -u valvetds -H php artisan queue:failed
sudo supervisorctl status
```

Monitor at minimum:

- HTTP 200 from `/up`
- PHP-FPM and Nginx availability
- Supervisor worker count and restart events
- Queue depth and failed jobs
- Central and tenant database connectivity
- Tenant provisioning success/failure
- PDF generation success/failure
- Disk usage in `storage/app/tenants/`
- MySQL disk capacity and connection limits
- Redis memory and persistence
- Log growth and backup completion

## 16. Rollback procedure

Application rollback alone is not sufficient if a deployment also changes the
database schema.

1. Place the application in maintenance mode.
2. Record the currently deployed commit/tag and migration status.
3. Stop or let queue jobs drain; do not process tenant data with mismatched code.
4. Deploy the previous reviewed release to `/var/www/valvetds`.
5. Do not run migrations backward unless the migration is explicitly reversible
   and an operations-reviewed rollback plan approves it.
6. Restore the database backup only if the previous application cannot safely
   read the deployed schema.
7. Restore `storage/app/tenants/` only when the backup timestamp matches the
   database snapshot.
8. Clear caches, rebuild optimized files, restart workers, reload Nginx, and verify.

```sh
cd /var/www/valvetds
sudo -u valvetds -H php artisan down --secret=<rollback-bypass-token>
sudo -u valvetds -H git checkout --detach <previous-approved-tag>
sudo -u valvetds -H composer install --no-dev --optimize-autoloader --no-interaction
sudo -u valvetds -H npm ci --ignore-scripts
sudo -u valvetds -H npm run build
sudo -u valvetds -H php artisan optimize:clear
sudo -u valvetds -H php artisan optimize
sudo -u valvetds -H php artisan queue:restart
sudo systemctl reload nginx
sudo -u valvetds -H php artisan up
```

If a tenant database migration has already run successfully, do not assume a
data-preserving rollback exists. Use the tested database and file restore
procedure instead.

## 17. Initial local setup

For local development:

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan admin:create
npm run build
```

SQLite is suitable for local development and tests. It does not model all MySQL
tenant database provisioning privileges; validate tenant provisioning with MySQL
before production.

Run the web application and assets:

```sh
composer run dev
```

This runs Laravel, the Vite server, and the queue listener in the configured
development environment. Run the test suite before a release:

```sh
php artisan test --compact
composer audit
vendor/bin/pint --dirty --format agent
```
