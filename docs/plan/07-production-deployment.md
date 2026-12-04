# Production Deployment and Operations

This runbook describes the supported Ubuntu VPS deployment for ValveTDS.
It covers first-time setup, every release, tenant databases, queue workers,
scheduling, PDF rendering, backups, verification, and rollback.

## 1. Deployment architecture

| Component | Production requirement |
|---|---|
| PHP | PHP 8.4 with the required Laravel extensions |
| Web server | Apache with PHP 8.4 FPM; document root must be `public/` |
| Central database | MySQL 8.0+ or MariaDB, named `valvedesk_central` in the examples |
| Tenant databases | Separate MySQL databases named `valvedesk_<tenant_uid>` |
| Queue | Redis 7 |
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
sudo apt install -y apache2 mysql-server redis-server supervisor \
  curl unzip git chromium-browser fonts-noto fonts-liberation \
  certbot python3-certbot-apache
```

Install Node.js 22. The current frontend and Puppeteer dependencies require at
least Node.js 22.13:

```sh
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
node --version
npm --version
```

Do not install the Ubuntu `nodejs` and `npm` packages from the default
repository before these commands; older Ubuntu releases can provide Node.js 12.

On Ubuntu, install PHP 8.4 using the server's approved PHP repository or
the system package source, then install Laravel's required extensions:

```sh
sudo apt install -y \
  php8.4-cli php8.4-fpm php8.4-mysql php8.4-mbstring \
  php8.4-xml php8.4-curl php8.4-zip php8.4-bcmath php8.4-gd
```

Restart services after installation:

```sh
sudo systemctl enable --now apache2
sudo systemctl enable --now mysql
sudo systemctl enable --now redis-server
sudo systemctl enable --now php8.4-fpm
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

Create the application directory as the `ubuntu` deployment user:

```sh
sudo mkdir -p /var/www/valvedesk.in
sudo chown -R ubuntu:ubuntu /var/www/valvedesk.in
sudo chmod 755 /var/www
```

Clone the reviewed release and check out the approved tag or branch:

```sh
git clone <repository-url> /var/www/valvedesk.in
cd /var/www/valvedesk.in
git checkout <approved-tag-or-commit>
```

Do not create a `.env` file from a checked-in secret. Create it on the server
with restricted permissions:

```sh
cd /var/www/valvedesk.in
cp .env.example .env
sudo chmod 640 .env
```

Generate the application key:

```sh
php artisan key:generate --force
```

Set literal production values in `.env`. Do not use shell-style fallback
expressions such as `${DB_HOST:-127.0.0.1}`; Laravel treats `:-` as part of the
environment variable name rather than as a shell default:

```dotenv
APP_NAME="ValveTDS"
APP_ENV=production
APP_KEY=<generated-by-artisan>
APP_DEBUG=false
APP_URL=https://<production-domain>

CENTRAL_DB_CONNECTION=mysql
CENTRAL_DB_HOST=127.0.0.1
CENTRAL_DB_PORT=3306
CENTRAL_DB_DATABASE=valvedesk_central
CENTRAL_DB_USERNAME=<central-app-user>
CENTRAL_DB_PASSWORD=<central-app-password>

# The queue/fallback database settings must align with the central database.
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=valvedesk_central
DB_USERNAME=<central-app-user>
DB_PASSWORD=<central-app-password>

SESSION_DRIVER=redis
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null

FILESYSTEM_DISK=local
CHROME_PATH=/snap/bin/chromium
BROWSERSHOT_TEMP_PATH=/home/ubuntu/valvedesk-browsershot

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

### 3.1 Redis configuration

Redis is used for queues, cache, and sessions:

```dotenv
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
REDIS_QUEUE_CONNECTION=default
```

Verify that Redis is running before deploying:

```sh
redis-cli ping
```

The command should return `PONG`.

## 4. Central and tenant MySQL setup

Create the central database:

```sql
CREATE DATABASE valvedesk_central
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Create a dedicated application account. Restrict host, password, network access,
and privileges to this account.

```sql
CREATE USER 'valvedesk_app'@'127.0.0.1'
  IDENTIFIED BY '<strong-random-password>';

CREATE USER 'valvedesk_app'@'localhost' IDENTIFIED BY '<strong-random-password>';

GRANT ALL PRIVILEGES ON `valvedesk_central`.* TO 'valvedesk_app'@'127.0.0.1';
GRANT ALL PRIVILEGES ON `valvedesk_%`.* TO 'valvedesk_app'@'127.0.0.1';
GRANT ALL PRIVILEGES ON valvedesk_central.* TO 'valvedesk_app'@'localhost';
GRANT ALL PRIVILEGES ON `valvedesk_%`.* TO 'valvedesk_app'@'localhost';

FLUSH PRIVILEGES;
```

MySQL wildcard database privileges allow the tenant database manager to create
and migrate only databases matching `valvedesk_%`. Do not grant global
administrative privileges to the application account. The exact least-privilege
grant should be validated for the selected MySQL or MariaDB release.

Verify the account before deployment:

```sh
mysql -h 127.0.0.1 -u valvedesk_app -p \
  -e "SELECT 1 FROM valvedesk_central.admins LIMIT 1;"
```

The final verification may fail until migrations create `admins`; that is
expected. Verify connectivity and database selection first.

Do not use a database root account in `.env`. Tenant database creation,
migration, and table access are performed by the configured application account
and must be tested with a disposable tenant.

## 5. Install dependencies and build assets

Use production-only Composer dependencies and the locked dependency set:

```sh
cd /var/www/valvedesk.in
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --ignore-scripts
npm run build
```

The second npm command is intentionally run without scripts; Puppeteer may need
to download Chrome in a different path. For a server-managed Chrome,
`CHROME_PATH` controls the browser used by Browsershot.

Verify the browser executable. Ubuntu may install Chromium through Snap, in
which case use its system path rather than relying on shell resolution:

```sh
command -v chromium || command -v google-chrome
/snap/bin/chromium --no-sandbox --headless --disable-gpu \
  --screenshot="$HOME/valvedesk-chrome.png" about:blank
ls -l "$HOME/valvedesk-chrome.png"
```

Snap redirects its private `/tmp` directory, so do not use `/tmp` for this
verification. DBus and UPower AppArmor warnings are non-fatal when Chromium
reports that the screenshot was written successfully. The configured
`BROWSERSHOT_TEMP_PATH` must be writable by the `ubuntu` account so Snap Chromium
can read Browsershot's temporary HTML and write the PDF before it is copied into
Laravel storage:

```sh
install -d -m 700 /home/ubuntu/valvedesk-browsershot
```

Use a non-hidden directory under the user's home. Snap Chromium's AppArmor
policy does not grant access to hidden home-directory paths such as `.cache`.

## 6. Configure storage and permissions

```sh
cd /var/www/valvedesk.in
sudo mkdir -p storage/app/tenants
sudo chown -R ubuntu:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} +
sudo find storage bootstrap/cache -type f -exec chmod 664 {} +
sudo find storage/app/tenants -type d -exec chmod 755 {} +
sudo find storage/app/tenants -type f -exec chmod 644 {} +
php artisan storage:link
```

Apache, PHP-FPM, and queue workers must run as users that can read and write
tenant private storage. Never add `storage/app/tenants/` to `public/storage`.
The provisioning and PDF jobs explicitly set tenant directories to `0755` and
generated PDFs to `0644` so PHP-FPM can serve private downloads when workers run
as `ubuntu`; those files remain outside the public web root.

If tenant files existed before these permission safeguards were introduced,
repair them once:

```sh
cd /var/www/valvedesk.in
sudo chown -R ubuntu:www-data storage/app/tenants
sudo find storage/app/tenants -type d -exec chmod 755 {} +
sudo find storage/app/tenants -type f -exec chmod 644 {} +
sudo systemctl reload php8.4-fpm
```

Verify that PHP-FPM can read an existing tenant PDF:

```sh
sudo -u www-data test -r \
  storage/app/tenants/<tenant_uid>/datasheets/<datasheet-file>.pdf \
  && echo "Readable by PHP-FPM"
```

## 7. Initial database migration and Super Admin

Clear stale cached configuration before the first migration:

```sh
cd /var/www/valvedesk.in
php artisan optimize:clear
php artisan migrate --database=central --force
```

Migrate existing tenant databases:

```sh
php artisan tenants:migrate --force --no-interaction
```

On a new server with no tenants yet, this command reports that no tenant
databases are available and succeeds without creating tenant data.

Create the initial Super Admin interactively:

```sh
php artisan admin:create
```

The command prompts for name, email, password, and confirmation. It is
intentionally interactive and must not receive a password in shell history or
deployment variables. Optional smoke verification:

```sh
php artisan tinker --execute \
  'App\Models\Admin::query()->count();'
```

Do not run `php artisan db:seed` unless a specific reviewed seed task is required.
Tenant databases are provisioned with `TenantDatabaseSeeder` by the provisioning
job.

## 8. Cache the production configuration

After the `.env` and first migration are correct:

```sh
cd /var/www/valvedesk.in
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan optimize
```

If `.env` changes, clear and rebuild caches:

```sh
php artisan optimize:clear
php artisan optimize
php artisan queue:restart
```

## 9. Configure Apache

Enable the modules required for Laravel routing, PHP-FPM, HTTPS, and response
headers:

```sh
sudo a2enmod proxy proxy_fcgi rewrite headers ssl
```

Create `/etc/apache2/sites-available/valvedesk.conf`:

```apache
<VirtualHost *:80>
    ServerName <production-domain>
    DocumentRoot /var/www/valvedesk.in/public

    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-Content-Type-Options "nosniff"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"

    LimitRequestBody 5242880

    <Directory /var/www/valvedesk.in/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <FilesMatch "\.php$">
        SetHandler "proxy:unix:/run/php/php8.4-fpm.sock|fcgi://localhost/"
    </FilesMatch>

    ErrorLog ${APACHE_LOG_DIR}/valvedesk-error.log
    CustomLog ${APACHE_LOG_DIR}/valvedesk-access.log combined
</VirtualHost>
```

Laravel's `public/.htaccess` handles front-controller rewrites.

Enable the site, then validate and reload Apache:

```sh
sudo a2ensite valvedesk
sudo a2dissite 000-default
sudo apache2ctl configtest
sudo systemctl reload apache2
sudo certbot --apache -d <production-domain> --redirect
```

## 10. Configure Supervisor

The application dispatches three operational queue types:

| Queue | Job | Recommended timeout |
|---|---|---|
| `provisioning` | Tenant database creation/migration | 270 seconds |
| `high` | Datasheet PDF generation | 60 seconds |
| `low` | Reserved scheduled/low-priority jobs | 60 seconds |
| `default` | General fallback work | 300 seconds |

Create `/etc/supervisor/conf.d/valvedesk-workers.conf`:

```ini
[program:valvedesk-provisioning]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php /var/www/valvedesk.in/artisan queue:work redis --queue=provisioning --sleep=3 --tries=3 --timeout=270
directory=/var/www/valvedesk.in
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=ubuntu
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/valvedesk.in/storage/logs/provisioning-worker.log
stopwaitsecs=300

[program:valvedesk-high-low]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php /var/www/valvedesk.in/artisan queue:work redis --queue=high,low,default --sleep=3 --tries=3 --timeout=60
directory=/var/www/valvedesk.in
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=ubuntu
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/valvedesk.in/storage/logs/application-worker.log
stopwaitsecs=90
```

Load and start the workers:

```sh
sudo chown -R ubuntu:ubuntu /var/www/valvedesk.in/storage/logs
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start valvedesk-provisioning:* valvedesk-high-low:*
sudo supervisorctl status
```

The workers must be restarted whenever the application code changes.
`php artisan queue:restart` asks current workers to exit gracefully;
Supervisor's `autorestart=true` starts replacements with the new release.

## 11. Configure the Laravel scheduler

The application schedules `app:expire-overdue-tenants` daily at 01:00.

Install the application cron entry:

```sh
crontab -e
```

Add:

```cron
* * * * * cd /var/www/valvedesk.in && php artisan schedule:run >> /dev/null 2>&1
```

Verify the schedule:

```sh
cd /var/www/valvedesk.in
php artisan schedule:list
php artisan app:expire-overdue-tenants
```

Use `onOneServer` and `withoutOverlapping` settings for scheduled work. If
multiple web servers are added, configure Redis or database cache so scheduler
locks are shared.

## 12. Every-deployment release procedure

Run this procedure only after code has passed CI and the release tag/commit has
been reviewed. Execute it from the application directory as `ubuntu`.

```sh
cd /var/www/valvedesk.in

# Optional: place the application in maintenance mode.
php artisan down --secret=<temporary-private-bypass-token>

# Install the exact reviewed release.
git fetch --tags --prune
git checkout --detach <approved-tag-or-commit>

# Install dependencies and rebuild assets.
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --ignore-scripts
npm run build

# Clear stale caches before schema and configuration updates.
php artisan optimize:clear

# Apply central database migrations.
php artisan migrate --database=central --force

# Apply migrations to every existing tenant database.
php artisan tenants:migrate --force --no-interaction

# Preserve ownership and readable permissions for existing private tenant files.
sudo chown -R ubuntu:www-data storage/app/tenants
sudo find storage/app/tenants -type d -exec chmod 755 {} +
sudo find storage/app/tenants -type f -exec chmod 644 {} +

# Rebuild optimized caches.
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan optimize

# Gracefully terminate old queue workers.
php artisan queue:restart

# Reload the web server and PHP-FPM after configuration changes.
sudo systemctl reload apache2
sudo systemctl reload php8.4-fpm

# Bring the application back online.
php artisan up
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
7. Confirm a database named `valvedesk_<tenant_uid>` is created.
8. Confirm tenant migrations complete.
9. Confirm the tenant private directories are created:
   `logos`, `schematics`, and `datasheets`.
10. Sign in to `/login` with the tenant Company Admin.

Check provisioning manually:

```sh
cd /var/www/valvedesk.in
php artisan queue:failed
php artisan queue:monitor redis --queues=provisioning,high,low,default
php artisan tenants:list
```

For a provisioning failure, correct the underlying database/browser/storage
configuration, then use the tenant provisioning retry action in the admin portal
or dispatch the reviewed retry command implemented for the tenant.
Do not manually change `provisioning_status` in the database.

## 14. Backups

Back up all of these components together or with matching timestamps:

1. Central database `valvedesk_central`
2. Every tenant database matching `valvedesk_%`
3. `storage/app/tenants/`
4. Production `.env`, if stored outside a secret manager
5. Application release tag/commit identifier

Example central and tenant database backup commands:

```sh
sudo install -d -m 700 -o ubuntu -g ubuntu /var/backups/valvedesk
cd /var/backups/valvedesk

TIMESTAMP=$(date -u +%Y%m%dT%H%M%SZ)
mysqldump \
  --single-transaction --routines --triggers \
  -h 127.0.0.1 -u <backup-user> -p valvedesk_central \
  | gzip -9 > "valvedesk_central-${TIMESTAMP}.sql.gz"

mysql -h 127.0.0.1 -u <backup-user> -p -N \
  -e "SHOW DATABASES LIKE 'tds\_%'" |
while read DATABASE_NAME; do
  mysqldump \
    --single-transaction --routines --triggers \
    -h 127.0.0.1 -u <backup-user> -p "$DATABASE_NAME" \
    | gzip -9 > "${DATABASE_NAME}-${TIMESTAMP}.sql.gz"
done
```

Use a backup account with dump/read privileges and password protected config,
not a shell argument. Encrypt and copy the output to off-site or object storage
and define retention separately:

```sh
tar -czf \
  "tenant-files-${TIMESTAMP}.tar.gz" \
  -C /var/www/valvedesk.in storage/app/tenants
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

cd /var/www/valvedesk.in
php artisan migrate:status --database=central
php artisan schedule:list
php artisan queue:monitor \
  redis --queues=provisioning,high,low,default
php artisan queue:failed
sudo supervisorctl status
```

Monitor at minimum:

- HTTP 200 from `/up`
- PHP 8.4 FPM and Apache availability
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
4. Deploy the previous reviewed release to `/var/www/valvedesk.in`.
5. Do not run migrations backward unless the migration is explicitly reversible
   and an operations-reviewed rollback plan approves it.
6. Restore the database backup only if the previous application cannot safely
   read the deployed schema.
7. Restore `storage/app/tenants/` only when the backup timestamp matches the
   database snapshot.
8. Clear caches, rebuild optimized files, restart workers, reload Apache, and verify.

```sh
cd /var/www/valvedesk.in
php artisan down --secret=<rollback-bypass-token>
git checkout --detach <previous-approved-tag>
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --ignore-scripts
npm run build
php artisan optimize:clear
php artisan optimize
php artisan queue:restart
sudo systemctl reload apache2
php artisan up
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



=====


test -x /snap/bin/chromium && echo "Chromium found"
php artisan optimize:clear
php artisan config:cache
php artisan queue:restart
sudo supervisorctl restart valvedesk-provisioning:* valvedesk-high-low:*