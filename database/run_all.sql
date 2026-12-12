\set ON_ERROR_STOP on


\echo 'Checking active database...'

SELECT current_database();

SELECT 1 / CASE
    WHEN current_database() = 'dine_n_brew_db'
    THEN 1
    ELSE 0
END AS database_check;

\echo 'Creating database tables...'
\ir 01_schema.sql


\echo 'Inserting Dine N Brew package data...'
\ir 02_seed_data.sql


\echo 'Creating stored functions...'
\ir 03_functions.sql


\echo 'Creating stored procedures...'
\ir 04_procedures.sql


\echo 'Creating validation and audit triggers...'
\ir 05_triggers.sql


\echo 'Core database initialization completed.'
\echo 'Permissions, PHP integration, and verification are pending.'
