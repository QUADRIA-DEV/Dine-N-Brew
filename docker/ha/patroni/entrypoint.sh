#!/bin/sh
set -eu

: "${PATRONI_NODE_NAME:?PATRONI_NODE_NAME is required}"
: "${PATRONI_SUPERUSER_PASSWORD:?PATRONI_SUPERUSER_PASSWORD is required}"
: "${PATRONI_REPLICATION_PASSWORD:?PATRONI_REPLICATION_PASSWORD is required}"

PATRONI_DATA_DIR="${PATRONI_DATA_DIR:-/var/lib/postgresql/data}"

# Docker Desktop may create a named-volume directory with mode 1777. PostgreSQL
# rejects that mode on its actual data directory. This opt-in test-only
# preflight changes just that directory -- never recursively -- then drops the
# process to postgres before Patroni or PostgreSQL starts.
if [ "$(id -u)" -eq 0 ]; then
    if [ "${PATRONI_ENSURE_DATA_DIR_PERMISSIONS:-0}" = "1" ]; then
        mkdir -p "${PATRONI_DATA_DIR}"
        chown postgres:postgres "${PATRONI_DATA_DIR}"
        chmod 0700 "${PATRONI_DATA_DIR}"
    fi

    exec gosu postgres "$0" "$@"
fi

# Production nodes must already contain a PostgreSQL cluster. This blocks
# accidental initdb on either preserved Dine-N-Brew volume. The test lab opts
# in explicitly with PATRONI_ALLOW_EMPTY_BOOTSTRAP=1 and disposable volumes.
if [ ! -f "${PATRONI_DATA_DIR}/PG_VERSION" ] \
    && [ "${PATRONI_ALLOW_EMPTY_BOOTSTRAP:-0}" != "1" ]; then
    echo "Refusing to bootstrap an empty PostgreSQL data directory." >&2
    echo "Use only the isolated test configuration with PATRONI_ALLOW_EMPTY_BOOTSTRAP=1." >&2
    exit 64
fi

export PATRONI_DATA_DIR
envsubst '${PATRONI_NODE_NAME} ${PATRONI_SUPERUSER_PASSWORD} ${PATRONI_REPLICATION_PASSWORD} ${PATRONI_DATA_DIR}' \
    < /etc/patroni/patroni.yml.template \
    > /tmp/dnb-patroni.yml

exec patroni /tmp/dnb-patroni.yml
