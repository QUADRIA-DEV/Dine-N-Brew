\set ON_ERROR_STOP on
-- Changes routine policies only; no tables or existing booking records change.
-- CREATE OR REPLACE preserves existing routine owners and grants. Do not rerun
-- the base permissions reset: it revokes the later availability-module grants.
-- Apply before deploying the matching password-protected deletion endpoint.
\ir ../04_procedures.sql
