

SELECT
    table_name
FROM information_schema.tables
WHERE table_schema = 'public'
  AND table_type = 'BASE TABLE'
  AND table_name IN (
      'admins',
      'packages',
      'bookings',
      'audit_logs'
  )
ORDER BY table_name;


SELECT
    table_name,
    ordinal_position,
    column_name,
    data_type,
    is_nullable,
    column_default
FROM information_schema.columns
WHERE table_schema = 'public'
  AND table_name IN (
      'admins',
      'packages',
      'bookings',
      'audit_logs'
  )
ORDER BY table_name, ordinal_position;


SELECT
    table_name,
    COUNT(*) AS total_columns
FROM information_schema.columns
WHERE table_schema = 'public'
  AND table_name IN (
      'admins',
      'packages',
      'bookings',
      'audit_logs'
  )
GROUP BY table_name
ORDER BY table_name;

SELECT
    tc.table_name,
    kcu.column_name,
    ccu.table_name AS referenced_table,
    ccu.column_name AS referenced_column
FROM information_schema.table_constraints tc
JOIN information_schema.key_column_usage kcu
    ON tc.constraint_name = kcu.constraint_name
   AND tc.constraint_schema = kcu.constraint_schema
JOIN information_schema.constraint_column_usage ccu
    ON tc.constraint_name = ccu.constraint_name
   AND tc.constraint_schema = ccu.constraint_schema
WHERE tc.table_schema = 'public'
  AND tc.constraint_type = 'FOREIGN KEY'
ORDER BY tc.table_name, kcu.column_name;


SELECT
    id,
    name,
    description,
    base_price,
    is_active,
    is_bookable
FROM packages
ORDER BY id;


SELECT
    name,
    (details_json ->> 'servings')::INTEGER
        AS servings,
    (details_json ->> 'service_hours')::INTEGER
        AS service_hours,
    (details_json ->> 'onsite_baristas')::INTEGER
        AS onsite_baristas,
    (details_json ->> 'onsite_preparation_percent')::INTEGER
        AS onsite_preparation_percent,
    (details_json ->> 'premade_percent')::INTEGER
        AS premade_percent
FROM packages
ORDER BY id;


SELECT
    COUNT(*) AS total_bookings
FROM bookings;


SELECT
    COUNT(*) AS total_audit_logs
FROM audit_logs;


SELECT
    COUNT(*) AS total_admins
FROM admins;


SELECT
    constraint_name,
    check_clause
FROM information_schema.check_constraints
WHERE constraint_schema = 'public'
  AND constraint_name = 'chk_audit_logs_actor_type';