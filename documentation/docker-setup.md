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
