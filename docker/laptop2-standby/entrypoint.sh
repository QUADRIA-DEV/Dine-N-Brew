#!/bin/sh
set -eu

: "${PGDATA:=/var/lib/postgresql/data}"

if [ "${1:-}" = "postgres" ]; then
    if [ ! -s "$PGDATA/PG_VERSION" ]; then
        echo "Refusing to start: Laptop 2 PGDATA is empty; restore it with the approved pg_basebackup procedure." >&2
        exit 64
    fi

    # A normal standby must have been created with pg_basebackup -R. After a
    # deliberate manual promotion the signal is removed; require an explicit
    # acknowledgement before a later restart can serve a writable cluster.
    if [ ! -f "$PGDATA/standby.signal" ] && [ "${DNB_ALLOW_PROMOTED_START:-0}" != "1" ]; then
        echo "Refusing to start a non-standby data directory without DNB_ALLOW_PROMOTED_START=1." >&2
        exit 65
    fi
fi

exec /usr/local/bin/docker-entrypoint.sh "$@"
