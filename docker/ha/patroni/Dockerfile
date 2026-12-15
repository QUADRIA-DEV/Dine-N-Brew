FROM postgres:17.12

# Patroni 4.1.6 was validated against the PostgreSQL 17.12 Debian image in
# the isolated HA lab. Keep the PostgreSQL minor version aligned with that lab.
RUN apt-get update \
    && apt-get install -y --no-install-recommends curl gettext-base python3-pip \
    && pip3 install --break-system-packages --no-cache-dir "patroni[etcd3]==4.1.6" "psycopg[binary]" \
    && rm -rf /var/lib/apt/lists/*

COPY entrypoint.sh /usr/local/bin/dnb-patroni-entrypoint
COPY patroni.yml.template /etc/patroni/patroni.yml.template

RUN chmod 0755 /usr/local/bin/dnb-patroni-entrypoint

# The entrypoint drops to postgres before running Patroni. It starts as root so
# the isolated test profile can normalize only its data-directory mountpoint.
USER root

ENTRYPOINT ["/usr/local/bin/dnb-patroni-entrypoint"]
