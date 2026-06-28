# Deploying Tracer (VPS + Portainer)

Tracer ships as a two-service Docker stack:

- **app** — FrankenPHP (PHP 8.2 + Caddy) serving the Laravel/Filament app with **automatic HTTPS**.
- **db** — MariaDB 11, seeded once with the migrated history from `deploy/tracer_seed.sql`.

## 1. DNS

Point your hostname at the VPS:

```
tracer.example.com   A     <your VPS IPv4>
tracer.example.com   AAAA  <your VPS IPv6>   # if available
```

## 2. Firewall

Allow inbound 80 and 443 (FrankenPHP needs 80 for the ACME challenge, 443 for traffic). With ufw-docker:

```
ufw route allow proto tcp from any to any port 80
ufw route allow proto tcp from any to any port 443
ufw route allow proto udp from any to any port 443   # HTTP/3
```

## 3. Environment

Copy `deploy/tracer.env.example` to `.env` (next to `docker-compose.yml`) and set real values:
`APP_DOMAIN`, `ACME_EMAIL`, a generated `APP_KEY`, and strong `DB_PASSWORD` / `DB_ROOT_PASSWORD`.

Generate an app key:
```
docker run --rm dunglas/frankenphp:1-php8.2 php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

## 4. Deploy in Portainer

1. **Stacks → Add stack → Git repository** (point at this repo) — or **Upload** the project so the build context, `docker-compose.yml`, and `deploy/tracer_seed.sql` are all present.
2. Paste the values from your `.env` into the **Environment variables** section.
3. **Deploy the stack.** Portainer builds the app image, starts MariaDB (which loads the seed on first run), then starts the app. The first request provisions the TLS certificate (can take ~30s).

Open **https://tracer.example.com** — the Filament login.

## 5. First login

The migrated users all carry plaintext-era passwords that were **discarded** on import — each is flagged to set a new password on first login. To get in:

- Use an admin account you control. If you need a fresh one, exec into the app container:
  ```
  docker exec -it <app-container> php artisan tinker --execute="\App\Models\User::create(['name'=>'Admin','username'=>'admin','email'=>'admin@yourdomain.com','password'=>'TEMP_password','role'=>\App\Enums\Role::Admin,'is_active'=>true]);"
  ```
- Log in, then have each staff member sign in once and set their password (they're forced to).

## Notes

- **Data** is seeded only on the **first** DB initialisation (empty `db_data` volume). To re-seed later, remove the `db_data` volume and redeploy, or import a fresh dump manually.
- **Backups**: dump the DB on a schedule, e.g. `docker exec <db> mariadb-dump -u root -p"$DB_ROOT_PASSWORD" tracer > tracer-$(date +%F).sql`.
- **Updates**: push code, then in Portainer re-pull/rebuild the stack. The app entrypoint runs `migrate --force` automatically on boot.
- **TLS certs** persist in the `caddy_data` volume — don't delete it or you'll re-request certificates (watch Let's Encrypt rate limits).
