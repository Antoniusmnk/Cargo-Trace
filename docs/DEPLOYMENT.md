# CargoTrace — Production Deployment & Optimization Guide

This technical guide outlines the procedures, environment requirements, optimization steps, and verification checklists necessary to deploy **CargoTrace** (Global Shipment Visibility & Tracking Platform) onto production infrastructure.

---

## 1. Production Architecture Overview

A resilient production deployment of CargoTrace is designed with a multi-tier decoupled structure:

```
[ Incoming Requests (HTTPS:443) ]
               │
               ▼
   [ Cloudflare / Reverse Proxy ] ── SSL Termination, DDoS Mitigation, Edge Caching
               │
               ▼
         [ Web Server ] ──────── Nginx 1.24+ / Apache 2.4 (Static Assets & FastCGI Routing)
               │
               ▼
      [ PHP 8.2+ Process Pool ] ─ PHP-FPM (OpCache Enabled, JIT Compilation)
               │
        ┌──────┴──────┬──────────────┬──────────────┐
        ▼             ▼              ▼              ▼
   [ MySQL 8.0+ ]  [ Redis ]   [ Queue Worker ]  [ Scheduler ]
   (Relational)   (Cache/Sess)  (Supervisor)     (cron)
```

### Key Production Requirements:
* **PHP Engine:** PHP 8.2 or 8.3 with extensions: `bcmath`, `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
* **Database:** MySQL 8.0+ or MariaDB 10.4+ with InnoDB engine and `utf8mb4_unicode_ci` collation.
* **Cache & Session Backend:** Database store or Redis.
* **Process Supervisor:** Systemd or Supervisor for queue workers and background automation.

---

## 2. Production Environment Variables Checklist (`.env`)

Never commit the production `.env` file to source control. Configure these variables in your hosting environment:

| Variable | Recommended Production Value | Description |
| :--- | :--- | :--- |
| `APP_NAME` | `CargoTrace` | Application branding name. |
| `APP_ENV` | `production` | **Critical:** Disables debugging helpers and enables production assertions. |
| `APP_KEY` | `base64:...` | 32-byte encryption key generated via `php artisan key:generate`. |
| `APP_DEBUG` | `false` | **Critical:** Must be `false` to prevent sensitive stack trace leaks. |
| `APP_URL` | `https://cargotrace.yourdomain.com` | Fully-qualified public HTTPS URL. |
| `LOG_CHANNEL` | `daily` / `stack` | Rotates log files daily to prevent disk exhaustion. |
| `LOG_LEVEL` | `error` | Filters verbose debug notices from production logs. |
| `DB_CONNECTION` | `mysql` | Relational database driver. |
| `DB_HOST` | `127.0.0.1` / RDS Host | Database host endpoint. |
| `DB_PORT` | `3306` | Database connection port. |
| `DB_DATABASE` | `cargotrace_prod` | Production database name. |
| `DB_USERNAME` | `cargotrace_user` | Dedicated unprivileged database user. |
| `DB_PASSWORD` | `[SECURE_STRONG_PASSWORD]` | Strong random password. |
| `SESSION_DRIVER` | `database` / `redis` | Persistent session driver across stateless worker nodes. |
| `SESSION_LIFETIME` | `120` | Session timeout in minutes. |
| `SESSION_ENCRYPT` | `true` | Encrypts session payloads at rest. |
| `SESSION_SECURE_COOKIE` | `true` | **Critical:** Ensures cookies are only transmitted over HTTPS. |
| `CACHE_STORE` | `database` / `redis` | Caching engine for rate limiting and Open-Meteo weather data. |
| `QUEUE_CONNECTION` | `database` / `redis` | Asynchronous queue driver for notification dispatching. |

---

## 3. Deployment Option A: Cloud PaaS (Railway / Render / Fly.io / Heroku)

Cloud Platform-as-a-Service (PaaS) providers offer rapid, containerized, zero-downtime deployments.

### 3.1 Build & Release Configuration
Configure the build and startup pipelines in your platform dashboard:

1. **Build Phase Command:**
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction && npm ci && npm run build
   ```

2. **Release / Migration Command (Run automatically before serving traffic):**
   ```bash
   php artisan migrate --force && php artisan db:seed --force && php artisan optimize:all
   ```

3. **Start Command:**
   * **Apache / Heroku Buildpack:** Uses the repository `Procfile`:
     ```procfile
     web: heroku-php-apache2 public/
     ```
   * **Docker / Generic PaaS:**
     ```bash
     php artisan serve --host=0.0.0.0 --port=$PORT
     ```

### 3.2 Database Provisioning
* Provision a managed MySQL instance on the platform (e.g., Railway MySQL plugin, Render MySQL, or AWS RDS).
* Inject the connection string parameters into the PaaS environment variables (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

---

## 4. Deployment Option B: Linux VPS (Ubuntu 22.04 / 24.04 LTS)

For self-hosted deployments on dedicated cloud VPS instances (DigitalOcean, AWS EC2, Hetzner, Linode):

### 4.1 Server Provisioning
```bash
# 1. Update system packages
sudo apt update && sudo apt upgrade -y

# 2. Install Nginx, MySQL 8, and PHP 8.2 with extensions
sudo apt install -y nginx mysql-server certbot python3-certbot-nginx \
    php8.2-fpm php8.2-mysql php8.2-curl php8.2-mbstring php8.2-xml php8.2-zip \
    php8.2-bcmath php8.2-tokenizer php8.2-intl git unzip supervisor

# 3. Install Composer globally
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# 4. Install Node.js (v20 LTS) & npm
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
```

### 4.2 Clone Application & Set Permissions
```bash
cd /var/www
sudo git clone https://github.com/your-username/cargo-trace.git cargotrace
cd cargotrace

# Configure permissions for web server
sudo chown -R www-data:www-data /var/www/cargotrace/storage /var/www/cargotrace/bootstrap/cache
sudo chmod -R 775 /var/www/cargotrace/storage /var/www/cargotrace/bootstrap/cache

# Build dependencies
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

### 4.3 Nginx Server Block Configuration
Create `/etc/nginx/sites-available/cargotrace.conf`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name cargotrace.yourdomain.com;
    root /var/www/cargotrace/public;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Content-Security-Policy "default-src 'self' https: data: 'unsafe-inline' 'unsafe-eval';" always;

    index index.php;
    charset utf-8;

    # Gzip Compression
    gzip on;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml application/xml+rss text/javascript image/svg+xml;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the configuration and obtain an SSL certificate:
```bash
sudo ln -s /etc/nginx/sites-available/cargotrace.conf /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx

# Install free Let's Encrypt SSL certificate
sudo certbot --nginx -d cargotrace.yourdomain.com
```

### 4.4 Queue Worker with Supervisor
Create `/etc/supervisor/conf.d/cargotrace-worker.conf`:
```ini
[program:cargotrace-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/cargotrace/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/cargotrace/storage/logs/worker.log
stopwaitsecs=3600
```
Start the worker:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start cargotrace-worker:*
```

### 4.5 Task Scheduling (Cron)
Add the Laravel schedule runner to the `www-data` crontab:
```bash
sudo crontab -u www-data -e
```
Append:
```cron
* * * * * cd /var/www/cargotrace && php artisan schedule:run >> /dev/null 2>&1
```

---

## 5. Production Optimization Pipeline

Laravel provides pre-compilation commands to serialize configurations, routes, and views into cached PHP bytecode, reducing request overhead by up to 60%.

### 5.1 Optimization Helper Commands
CargoTrace defines quick Composer helper scripts in `composer.json`:

* **Compile All Caches (Run on deployment):**
  ```bash
  composer run optimize:all
  ```
  *Executes:*
  - `php artisan config:cache` (Merges configuration files into a single optimized array)
  - `php artisan route:cache` (Generates a compiled route registration file)
  - `php artisan view:cache` (Pre-compiles all Blade templates into raw PHP)

* **Clear All Caches (For debugging / maintenance):**
  ```bash
  composer run optimize:clear
  ```

---

## 6. Post-Deployment Smoke Test Checklist

Execute this verification sequence immediately following a production deployment:

- [ ] **1. HTTPS & Security Headers Verification:**
  - Visit `https://cargotrace.yourdomain.com` and ensure SSL certificate is valid (A-grade on SSL Labs).
  - Verify headers: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`.
- [ ] **2. Authentication & RBAC Verification:**
  - Log in with Administrator (`admin@cargotrace.com`). Confirm access to `/admin/dashboard`, `/fleet-map`, `/admin/audit-logs`.
  - Log in with Logistics Operator (`operator@cargotrace.com`). Confirm access to `/operator/dashboard`, `/exceptions`.
  - Log in with Customer (`customer@cargotrace.com`). Confirm that navigating to `/fleet-map` or `/exceptions` triggers `HTTP 403 Forbidden`.
- [ ] **3. Rate Limiting Protection Test:**
  - Attempt 5 incorrect passwords on `/login`. Confirm 401 response.
  - Attempt the 6th login. Confirm `HTTP 429 Too Many Requests` with message *"Terlalu banyak percobaan masuk. Silakan coba lagi dalam beberapa saat."*
- [ ] **4. Interactive Mapping & Leaflet.js:**
  - Open a shipment tracking page (e.g., `/shipments/1/tracking`).
  - Verify OpenStreetMap raster tiles render crisply without CORS or mixed-content warnings.
  - Confirm polyline rute originates at origin port, passes waypoints, and reaches destination port.
- [ ] **5. Live Maritime Weather Integration:**
  - Verify marine weather panel loads condition, temperature, and wind speed.
  - Inspect database `cache` table or logs: verify cached key `weather_LAT_LON` is stored with a 30-minute expiration.
- [ ] **6. Exception Management Lifecycle:**
  - Create a test exception with delay hours. Verify shipment ETA recalculation and `is_delayed = true` flag.
  - Resolve the exception and confirm an immutable entry is added to `audit_logs`.
- [ ] **7. In-App Notifications:**
  - Confirm customer receives instant unread notification badge on status updates.
  - Mark notification as read and verify unread count decrements dynamically.
