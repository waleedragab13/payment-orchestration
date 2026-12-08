# Local Docker stack

This repository includes an isolated Docker Compose stack for local development. It uses a separate Compose project name, network, containers, and named volumes; it does not bind the common ports used by the shared external stack.

## Start

```bash
cp .env.example .env
docker compose -f docker-compose.local.yml up -d --build
docker compose -f docker-compose.local.yml exec app php artisan key:generate
docker compose -f docker-compose.local.yml exec app php artisan migrate
docker compose -f docker-compose.local.yml exec app php artisan identity:bootstrap-super-admin admin@example.test --name="Local Admin"
```

The application is available at `http://localhost:18080/login`. To use `engaz.payment`, add this entry to the host machine's `/etc/hosts`:

```text
127.0.0.1 engaz.payment
```

Then use `http://engaz.payment:18080/login`.

## Isolated ports

| Service | Host port | Container port |
| --- | ---: | ---: |
| Nginx/application | 18080 | 80 |
| MySQL | 13306 | 3306 |
| Redis | 16379 | 6379 |

The application uses the service names `database` and `redis` internally. Do not change them to `localhost` inside the containers.

The PHP entrypoint grants write access only to Laravel runtime directories (`storage` and `bootstrap/cache`) because the application source is bind-mounted. It does not change source-file ownership.

Passport signing keys in `storage/oauth-private.key` and `storage/oauth-public.key` are kept at mode `660`, owned by `root:www-data`; this satisfies Passport while allowing PHP-FPM to read them. The mode is restored automatically when the local app container starts.

## Stop and inspect

```bash
docker compose -f docker-compose.local.yml ps
docker compose -f docker-compose.local.yml logs -f web app
docker compose -f docker-compose.local.yml down
```

`down` preserves the named local database and Redis volumes. To remove only this stack's data, use `docker compose -f docker-compose.local.yml down -v` after confirming that the local data is disposable.
