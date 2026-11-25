# Deploy en VPS Ubuntu (Laravel + PostgreSQL)

## Stack objetivo

- Ubuntu LTS
- Nginx + PHP-FPM 8.3+
- PostgreSQL 16+
- Redis
- Certbot (HTTPS)
- Supervisor (`queue:work`)
- Cron (`schedule:run`)

## 1. Paquetes

```bash
sudo apt update
sudo apt install -y nginx postgresql postgresql-contrib redis-server \
  php8.3-fpm php8.3-cli php8.3-pgsql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-bcmath php8.3-intl php8.3-redis unzip git composer
```

## 2. Base de datos

```bash
sudo -u postgres createuser drc_estudio
sudo -u postgres createdb -O drc_estudio drc_estudio
sudo -u postgres psql -c "ALTER USER drc_estudio PASSWORD 'CAMBIAR';"
```

## 3. App

```bash
sudo mkdir -p /var/www/drc-estudio
sudo chown $USER:www-data /var/www/drc-estudio
git clone https://github.com/ingrsuarez/drc-estudio.git /var/www/drc-estudio
cd /var/www/drc-estudio
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force
```

Ajustar `.env`:

```
APP_NAME="DRC Estudio"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=drc_estudio
DB_USERNAME=drc_estudio
DB_PASSWORD=CAMBIAR

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
REDIS_CLIENT=phpredis
```

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwx storage bootstrap/cache
```

## 4. Nginx (sketch)

```nginx
server {
    listen 80;
    server_name tu-dominio;
    root /var/www/drc-estudio/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

```bash
sudo certbot --nginx -d tu-dominio
```

## 5. Queue + scheduler

Supervisor (`/etc/supervisor/conf.d/drc-estudio-worker.conf`):

```ini
[program:drc-estudio-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/drc-estudio/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/drc-estudio/storage/logs/worker.log
```

Cron:

```
* * * * * www-data cd /var/www/drc-estudio && php artisan schedule:run >> /dev/null 2>&1
```

## 6. Backup PostgreSQL

```bash
0 2 * * * pg_dump -U drc_estudio drc_estudio | gzip > /var/backups/drc_estudio_$(date +\%F).sql.gz
```
