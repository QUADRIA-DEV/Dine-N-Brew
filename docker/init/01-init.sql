
\set ON_ERROR_STOP on

\getenv app_password DB_PASSWORD
\getenv admin_db_password DB_ADMIN_PASSWORD
\getenv admin_username ADMIN_SEED_USERNAME
\getenv admin_password ADMIN_SEED_PASSWORD


SELECT format(
    'CREATE ROLE dnb_app LOGIN PASSWORD %L',
    :'app_password'
) \gexec

SELECT format(
    'CREATE ROLE dnb_admin_app LOGIN PASSWORD %L',
    :'admin_db_password'
) \gexec


\ir /database/run_core.sql

\ir /database/06_roles_and_permissions.sql
\ir /database/availability.sql

CREATE EXTENSION IF NOT EXISTS pgcrypto;

INSERT INTO public.admins (
    username, password_hash, full_name
)
VALUES (
    :'admin_username',
    crypt(:'admin_password', gen_salt('bf', 12)),
    'Development Administrator'
);

\echo 'Dine-N-Brew database initialization completed.'
