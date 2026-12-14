# Docker setup

Use Docker Desktop with Docker Compose enabled. These steps create a new local PostgreSQL volume; they do not use the Windows PostgreSQL database.

1. Clone the repository and open PowerShell in the project folder.
2. Create a private local environment file:

   ```powershell
   Copy-Item .env.docker.example .env.docker
   ```

3. Open `.env.docker` and replace every placeholder password. Keep this file private; it is ignored by Git.
4. Start the application:

   ```powershell
   docker compose --env-file .env.docker up --build -d
   ```

5. Open [http://localhost:8090/](http://localhost:8090/) in a browser. The administrator login is [http://localhost:8090/admin/login.php](http://localhost:8090/admin/login.php), using `ADMIN_SEED_USERNAME` and `ADMIN_SEED_PASSWORD` from your local `.env.docker`.

Apache serves only `public/`. Repository configuration, SQL, tests, documentation, and hidden files are outside the web root. Older `/public/...` bookmarks must be updated. PHP filesystem includes continue to resolve from the repository.

The first startup initializes a fresh `postgres_data` volume. It creates the administrators, packages, bookings, feedback, and audit-log tables; booking/feedback procedures; booking triggers; least-privilege roles; and the seeded administrator account. The three party packages are seeded as active and bookable.

## Updating an existing database

Docker initialization SQL does not rerun for an existing named volume. After pulling a change that includes a database upgrade, apply the versioned script while the database container is running; this is safe to rerun and does not rebuild or delete the volume:

```powershell
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/20261214_compatibility_and_permissions.sql
```

See [`database/upgrades/README.md`](../database/upgrades/README.md) for the upgrade policy and safety guarantees.

## Booking emails (SMTP)

Booking acknowledgment, approval, and post-event feedback invitation emails are optional by default. Set
`SMTP_ENABLED=true` in your private `.env.docker` only after configuring the
SMTP settings below. An approval email is sent only after a successful
`Pending` to `Confirmed` status transition, and a party-package feedback
invitation is sent only after a successful `Confirmed` to `Completed`
transition. `PUBLIC_BASE_URL` must be the public, absolute HTTP(S) URL of the
web-served public root (not `feedback.php` itself); it is used to build the
sensitive feedback-link URL. In the supplied Docker setup Apache serves the
repository root, so local testing uses `http://localhost:8090/public`. A
production deployment whose document root is already `public/` should use its
site URL without appending `/public`. A mail failure is logged by the web container but never rolls back a saved booking,
confirmation, or completion.

```ini
SMTP_ENABLED=true
SMTP_HOST=smtp.provider.example
SMTP_PORT=587
SMTP_USERNAME=your-smtp-username
SMTP_PASSWORD=your-smtp-password
SMTP_ENCRYPTION=tls
SMTP_FROM_ADDRESS=no-reply@your-domain.example
SMTP_FROM_NAME=Dine N Brew
PUBLIC_BASE_URL=https://booking.example.com
```

For safe local testing, start the bundled Mailpit profile and use these local
settings instead (Mailpit has no username/password):

```powershell
docker compose --env-file .env.docker --profile mail-test up -d --build
```

```ini
SMTP_ENABLED=true
SMTP_HOST=mailpit
SMTP_PORT=1025
SMTP_USERNAME=
SMTP_PASSWORD=
SMTP_ENCRYPTION=none
SMTP_FROM_ADDRESS=no-reply@example.test
SMTP_FROM_NAME=Dine N Brew
PUBLIC_BASE_URL=http://localhost:8090/public
```

Open [http://localhost:8025](http://localhost:8025) to inspect delivered local
messages. PHPMailer is installed into the web image at build time from
`composer.json`; no host-side PHP dependency installation is required.

For routine stops and starts, use:

```powershell
docker compose --env-file .env.docker stop
docker compose --env-file .env.docker start
```

Do not use `docker compose down -v` unless everyone agrees to permanently remove that laptop's local Docker database.

## Package Management upgrade

For an existing Docker database, back it up and run the migration before rebuilding the web service. Run the migration again if you applied an earlier version that added the package image column. The migration removes the column when it contains no saved photos. If the migration reports saved photos, preserve them outside the database before removing them. Fresh databases receive the package management grants during initialization.

```powershell
docker compose --env-file .env.docker exec -T db psql -X -U postgres -d dine_n_brew -f /database/upgrades/20261214_package_management.sql
docker compose --env-file .env.docker up -d --build --no-deps web
```

Open **Package Management** from the Admin Dashboard. New packages are inactive by default. Activating a package publishes it on Offers and makes it selectable for booking. Deactivating it leaves the package and its existing bookings in the database.

## Quick checks

```powershell
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker logs db --tail 50
```

`db` should be healthy and the database log should include `Dine-N-Brew database initialization completed.` On later starts, initialization scripts do not run again because PostgreSQL retains the named volume.
