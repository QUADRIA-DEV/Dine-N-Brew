\set ON_ERROR_STOP on

BEGIN;
LOCK TABLE public.packages IN ACCESS EXCLUSIVE MODE;
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = 'packages' AND column_name = 'image_data'
    ) THEN
        IF EXISTS (SELECT 1 FROM public.packages WHERE image_data IS NOT NULL) THEN
            RAISE EXCEPTION 'Package photos are still saved. Export them before removing the image_data column.';
        END IF;
        ALTER TABLE public.packages DROP COLUMN image_data;
    END IF;
END;
$$;

UPDATE public.packages SET is_bookable = is_active
WHERE details_json->>'category' = 'party' AND is_bookable <> is_active;
UPDATE public.packages SET details_json = details_json - 'image_type'
WHERE details_json->>'category' = 'party' AND details_json ? 'image_type';
\ir ../package_management_grants.sql
COMMIT;
