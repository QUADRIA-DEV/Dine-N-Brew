
BEGIN;

INSERT INTO packages (
    name,
    description,
    booking_purpose,
    details_json,
    base_price,
    is_active,
    is_bookable
)
VALUES (
    'PARTY PACKAGE A — ALL COFFEE DRINKS',
    'All coffee drinks · 100 cups · 3 hours of service · 2 baristas on-site.',
    'Mobile coffee catering for a party or event',
    jsonb_build_object(
        'category', 'party',
        'code', 'A',
        'drink_category', 'All Coffee Drinks',
        'base_price', 15000,
        'servings', 100,
        'on_site_percent', 50,
        'pre_made_percent', 50,
        'cup_size', '500ml, transferable to 22oz cup (iced)',
        'flavor_options', jsonb_build_array(
            '3 Flavor Options'
        ),
        'service_hours', 3,
        'baristas', 2
    ),
    15000.00,
    TRUE,
    FALSE
)
ON CONFLICT (name) DO UPDATE SET
    description = EXCLUDED.description,
    booking_purpose = EXCLUDED.booking_purpose,
    details_json = EXCLUDED.details_json,
    base_price = EXCLUDED.base_price;

INSERT INTO packages (
    name,
    description,
    booking_purpose,
    details_json,
    base_price,
    is_active,
    is_bookable
)
VALUES (
    'PARTY PACKAGE B — ALL NON-COFFEE DRINKS',
    'All non-coffee drinks · 100 cups · 3 hours of service · 2 baristas on-site.',
    'Mobile non-coffee beverage catering for a party or event',
    jsonb_build_object(
        'category', 'party',
        'code', 'B',
        'drink_category', 'All Non-Coffee Drinks',
        'base_price', 12500,
        'servings', 100,
        'on_site_percent', 70,
        'pre_made_percent', 30,
        'cup_size', '500ml, transferable to 22oz cup (iced)',
        'flavor_options', jsonb_build_array(
            '5 Flavor Options'
        ),
        'service_hours', 3,
        'baristas', 2
    ),
    12500.00,
    TRUE,
    FALSE
)
ON CONFLICT (name) DO UPDATE SET
    description = EXCLUDED.description,
    booking_purpose = EXCLUDED.booking_purpose,
    details_json = EXCLUDED.details_json,
    base_price = EXCLUDED.base_price;

INSERT INTO packages (
    name,
    description,
    booking_purpose,
    details_json,
    base_price,
    is_active,
    is_bookable
)
VALUES (
    'PARTY PACKAGE C — MIXED COFFEE & NON-COFFEE DRINKS',
    'Mixed coffee and non-coffee drinks · 100 cups · 3 hours of service · 2 baristas on-site.',
    'Mixed coffee and non-coffee catering for a party or event',
    jsonb_build_object(
        'category', 'party',
        'code', 'C',
        'drink_category', 'Mixed Coffee & Non-Coffee Drinks',
        'base_price', 13500,
        'servings', 100,
        'on_site_percent', 60,
        'pre_made_percent', 40,
        'cup_size', '500ml, transferable to 22oz cup (iced)',
        'flavor_options', jsonb_build_array(
            '3 Flavor Options for Coffee Drinks',
            '3 Flavor Options for Non-Coffee Drinks'
        ),
        'service_hours', 3,
        'baristas', 2
    ),
    13500.00,
    TRUE,
    FALSE
)
ON CONFLICT (name) DO UPDATE SET
    description = EXCLUDED.description,
    booking_purpose = EXCLUDED.booking_purpose,
    details_json = EXCLUDED.details_json,
    base_price = EXCLUDED.base_price;

COMMIT;
