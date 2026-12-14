\set ON_ERROR_STOP on

BEGIN;
ALTER TABLE public.packages ADD COLUMN IF NOT EXISTS image_data BYTEA;
UPDATE public.packages SET is_bookable = is_active
WHERE details_json->>'category' = 'party' AND is_bookable <> is_active;
\ir ../package_management_grants.sql
COMMIT;
