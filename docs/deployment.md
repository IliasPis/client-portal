# Deployment

The repository contains a [Dockerfile](../Dockerfile) and a [compose file](../compose.yaml) for one machine. One image runs as three services: the application, the queue and the schedule. A second image is the web server and holds only the public files.

```mermaid
flowchart LR
    Internet --> Proxy[Server with HTTPS] --> Web[web<br>nginx]
    Web --> App[app<br>PHP-FPM]
    App --> DB[(postgres)]
    App --> Storage[(storage)]
    Queue[queue] --> DB
    Queue --> SMTP[Mail server]
    Scheduler[scheduler] --> DB
```

## First start

1. Copy `.env.example` to `.env` and set at least these values:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://portal.example.com
   APP_TIMEZONE=Europe/Athens
   SESSION_SECURE_COOKIE=true
   TRUSTED_PROXIES=*

   DB_DATABASE=client_portal
   DB_USERNAME=client_portal
   DB_PASSWORD=…

   MAIL_MAILER=smtp
   MAIL_HOST=…
   MAIL_USERNAME=…
   MAIL_PASSWORD=…
   MAIL_FROM_ADDRESS=portal@example.com
   ```

   `TRUSTED_PROXIES=*` is right here because the port of the portal is open only to the machine itself.

2. Build the images and create the key. Put the printed value into `.env` as `APP_KEY`.

   ```bash
   docker compose build
   docker compose run --rm --no-deps app php artisan key:generate --show
   ```

3. Start everything. The migrations run first, and the other services wait for them.

   ```bash
   docker compose up --detach --wait
   docker compose exec app php artisan db:seed --force
   docker compose exec app php artisan portal:staff
   ```

   The seeder adds the roles and a catalogue of service types. The last command asks for the first account of the team.

4. Let the web server that ends HTTPS pass requests to `127.0.0.1:8000`. `APP_PORT` changes the port.

## Updates

```bash
git pull
docker compose build
docker compose up --detach --wait
docker compose exec app php artisan db:seed --force
```

The seeder can run again at any time. It adds new permissions and leaves changed categories alone.

## Backups

Two things have to be kept together: the database and the uploaded files.

```bash
docker compose exec -T postgres sh -c 'pg_dump --username="$POSTGRES_USER" "$POSTGRES_DB"' | gzip > portal.sql.gz
docker compose cp app:/var/www/html/storage/app/private ./files
```

`APP_KEY` belongs in the same safe place as the passwords. Without it, open sessions and queued invitations cannot be read.

## Without containers

The portal needs PHP 8.4 with `intl` and `pdo_pgsql`, PostgreSQL and a web server that points to `public`. Besides the web server two things have to run:

```cron
* * * * * php /path/to/artisan schedule:run
```

```bash
php artisan queue:work --tries=3 --max-time=3600
```

After each update: `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan db:seed --force`, `php artisan optimize` and `php artisan queue:restart`.

## Watching it

- `/up` answers as long as the application starts.
- The containers write their log to the standard output: `docker compose logs --follow app queue`.
- `php artisan queue:failed` lists emails that could not be sent after three attempts.
