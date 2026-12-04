# Deployment (Podman)

TestOps ships as a single application image built from `Dockerfile` and run with
`docker-compose.yml` through Podman. The stack is:

| Service | Role |
| --- | --- |
| `app` | PHP 8.5 + Apache, serves `public/`, listens on container port 80 |
| `worker` | `php artisan queue:work` (database queue) |
| `scheduler` | `php artisan schedule:work` (one instance only) |
| `db` | PostgreSQL 17 with a named data volume |

Named volumes `storage` (uploads, compiled views, logs) and `db-data` survive
container replacement. Nothing in this stack is publicly reachable except the
`app` port; put a TLS-terminating reverse proxy in front for production.

The commands below assume a Linux host with a POSIX shell (Podman runs
natively there). On Windows, run them inside WSL or the Podman machine.

## Prerequisites

- Podman 4.7+ with a Compose provider: `podman compose` (Podman 5+ delegates to
  an installed provider) or the standalone `podman-compose`. Check with
  `podman compose version`; if it errors, install `podman-compose` and use that
  command in place of `podman compose` below.
- Git, and enough disk for the image plus the two volumes.
- A reverse proxy (Caddy, Traefik, nginx) if the app is exposed beyond localhost.

## Build the image

```sh
podman build --target runtime --layers -t testops:latest .
```

CI runs the same command on every push and pull request.

## Environment and secrets

Create `.env` in the project root on the host. Compose reads it for
interpolation and injects it into the `app`, `worker`, and `scheduler`
containers; the `db` service receives only the `POSTGRES_*` values. It is
excluded from the image and from Git; never commit it and never bake it into an
image.

Required keys for production:

| Key | Value |
| --- | --- |
| `APP_NAME` | `TestOps` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | Public URL, e.g. `https://testops.example.com` |
| `APP_KEY` | `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"` |
| `LOG_LEVEL` | `warning` |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | `db` |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | Same value as `POSTGRES_DB` (defaults to `testops`) |
| `DB_USERNAME` | Same value as `POSTGRES_USER` (defaults to `testops`) |
| `DB_PASSWORD` | Strong, unique database password |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `SESSION_SECURE_COOKIE` | `true` when served over HTTPS |
| `MAIL_MAILER` | `resend` |
| `RESEND_API_KEY` | Resend API key with a verified sending domain |
| `MAIL_FROM_ADDRESS` | Sender on the verified Resend domain |
| `MAIL_FROM_NAME` | `${APP_NAME}` |

`APP_PORT` optionally changes the published host port (default `8080`).

Secrets rules:

- Keep `.env` readable only by the deploying user (`chmod 600 .env`).
- Rotate `RESEND_API_KEY` and the database password by editing `.env` and
  recreating the affected containers.
- Changing `APP_KEY` invalidates existing sessions and encrypted payloads; do it
  only as a deliberate rotation.
- CI never receives these values. Add them as GitHub Actions secrets only if a
  future workflow needs them.

## First deployment

```sh
# 1. Database first, so migrations can connect.
podman compose up -d db

# 2. Schema.
podman compose run --rm app php artisan migrate --force

# 3. Reference data: roles, permissions, and system settings. Every seeder is
#    idempotent and none of them creates an account.
podman compose run --rm app php artisan db:seed --force

# 4. Exactly one Super Admin. Run this from an interactive shell; it prompts for
#    the name, email, and password.
podman compose run --rm app php artisan super-admin:provision

# 5. Build and start the rest.
podman compose up -d --build

# 6. Verify.
curl -fsS http://localhost:8080/up
```

The app container caches configuration and compiled views at start
(`docker/entrypoint.sh`). Route caching is skipped because the root route is a
closure. The worker and scheduler set `SKIP_STARTUP_CACHE=1`, so only the app
container writes to the shared storage volume during startup.

## Updating

```sh
git pull
podman compose build
podman compose run --rm app php artisan migrate --force
podman compose run --rm app php artisan db:seed --force
podman compose up -d
curl -fsS http://localhost:8080/up
```

`podman compose up -d` recreates the app, worker, and scheduler containers, so
queue workers pick up new code. Do not run `php artisan queue:restart` manually.

## Operations

```sh
podman compose logs -f app          # application logs
podman compose logs -f worker       # queue logs
podman compose ps                   # service health
podman compose restart app          # reload config after an .env change
```

- Run exactly one `scheduler` instance; `schedule:work` loops every minute.
- The `worker` uses the database queue and retries failed jobs three times.
- The `app` healthcheck calls `/up`, which does not touch the database. A
  healthy app can still fail requests while `db` is starting; workers restart
  automatically in that window.

## Storage and backups

Uploads are stored on the `storage` volume at
`/var/www/html/storage/app/private`. Back it up together with the database.

```sh
# Database dump (Compose reads DB_* from .env).
podman compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' > db-backup.sql

# Storage archive.
podman run --rm -v testops_storage:/data -v "$PWD":/backup:Z alpine \
    tar czf /backup/storage-backup.tgz -C /data .
```

The volume prefix is the Compose project name (the directory name, `testops`
by default). Run `podman volume ls` to confirm the exact name.

Restore into a fresh stack:

```sh
podman compose up -d db
podman compose exec -T db sh -c 'psql -U "$POSTGRES_USER" "$POSTGRES_DB"' < db-backup.sql
```

## TLS and reverse proxy

Terminate TLS at a reverse proxy and forward to `127.0.0.1:8080`. Set
`APP_URL` to the public HTTPS URL and `SESSION_SECURE_COOKIE=true`. Laravel's
trusted-proxy configuration is not enabled in this repository; if the proxy
does not preserve the original scheme, configure trusted proxies in
`bootstrap/app.php` before relying on generated HTTPS URLs.

## Troubleshooting

- **`Vite manifest not found`** — the image was built without the assets stage
  output; rebuild with `podman build --target runtime ...`.
- **500 after changing `.env`** — the container caches config at start; run
  `podman compose restart app worker scheduler`.
- **`permission denied` writing storage** — the named volume must be mounted at
  `/var/www/html/storage`; do not bind-mount host directories without `:Z` on
  SELinux hosts.
- **Database authentication failure** — `DB_USERNAME`, `DB_PASSWORD`, and
  `DB_DATABASE` must match `POSTGRES_*`; changing them on an existing volume
  requires recreating the volume or altering the role inside Postgres.
- **SELinux** — use the named volumes in `docker-compose.yml`; add `:Z` to any
  bind mount.
