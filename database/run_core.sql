\set ON_ERROR_STOP on

\echo 'STEP 1: Creating database tables...'
\ir 01_schema.sql

\echo 'STEP 2: Loading confirmed packages...'
\ir 02_seed_data.sql

\echo 'STEP 3: Creating stored functions...'
\ir 03_functions.sql

\echo 'STEP 4: Creating stored procedures...'
\ir 04_procedures.sql

\echo 'STEP 5: Creating database triggers...'
\ir 05_triggers.sql

\echo 'Core database scripts completed.'
\echo 'Permissions and integration are not yet enabled.'
