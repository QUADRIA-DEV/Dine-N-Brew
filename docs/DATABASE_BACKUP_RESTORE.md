# Final PostgreSQL backup and restore

The one authoritative submission archive is `C:\DNB-Backups\Dine-N-Brew_DBA_Final_Database.dump`. Keep it outside Git and do not overwrite it.

## Verified archive

The archive was built on Laptop 1 from the verified 12-booking historical baseline in an isolated PostgreSQL 17 database. It was archive-read and separately restored into another disposable PostgreSQL 17 container. The verified restored contents are 1,000,012 bookings (12 actual and 1,000,000 generated), 1,000,025 audit logs, three optimization indexes, five booking triggers, 47 functions, 10 procedures, two views, and 17 booking constraints.

Run this read-only verification on Laptop 1:

```powershell
Get-FileHash C:\DNB-Backups\Dine-N-Brew_DBA_Final_Database.dump -Algorithm SHA256
docker run --rm -v C:\DNB-Backups:/backups:ro postgres:17.12 pg_restore -l /backups/Dine-N-Brew_DBA_Final_Database.dump
```

The expected SHA-256 is `AA9DE1F50DA474C8C207764721E31B67FA76C8F04901C85858703E1F9E6D9DB8`.

## Restore test

Restore only into an isolated PostgreSQL 17 container or a separate empty database. PostgreSQL roles are cluster-level and are not included in a custom database archive, so create the documented Dine N’ Brew roles first and set login passwords separately from a secret store.

```powershell
# Replace TEST_CONTAINER with an isolated PostgreSQL 17 container.
docker exec TEST_CONTAINER createdb -U postgres dine_n_brew_restore_check
docker cp C:\DNB-Backups\Dine-N-Brew_DBA_Final_Database.dump TEST_CONTAINER:/tmp/Dine-N-Brew_DBA_Final_Database.dump
docker exec TEST_CONTAINER pg_restore -U postgres -d dine_n_brew_restore_check --exit-on-error /tmp/Dine-N-Brew_DBA_Final_Database.dump
docker exec TEST_CONTAINER psql -X -U postgres -d dine_n_brew_restore_check -c "SELECT COUNT(*) AS total_bookings, COUNT(*) FILTER (WHERE record_source = 'actual') AS actual_bookings, COUNT(*) FILTER (WHERE record_source = 'generated') AS generated_bookings FROM public.bookings; SELECT COUNT(*) AS audit_logs FROM public.audit_logs; SELECT indexname FROM pg_indexes WHERE schemaname='public' AND tablename='bookings' ORDER BY indexname;"
```

Do not restore over an existing application database. The public GitHub repository must contain the source, SQL, HA material, and evidence only; submit this customer-containing archive through the instructor’s authorized private channel.

## Restore in pgAdmin

Create an empty database on an isolated server, right-click it in pgAdmin, choose **Restore**, choose `Dine-N-Brew_DBA_Final_Database.dump`, set format to **Custom or tar**, and restore as a role able to create the archived objects.
