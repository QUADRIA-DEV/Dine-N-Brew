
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
    'Party Package A',
    'All Coffee Drinks',
    'Party Package A',
    jsonb_build_object(
        'beverage_type', 'All Coffee Drinks',
        'servings', 100,
        'onsite_preparation_percent', 50,
        'premade_percent', 50,
        'cup_size_ml', 500,
        'iced_cup_size_oz', 22,
        'coffee_flavor_options', 3,
        'non_coffee_flavor_options', 0,
        'service_hours', 3,
        'onsite_baristas', 2
    ),
    15000.00,
    TRUE,
    FALSE
)
ON CONFLICT (name) DO NOTHING;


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
    'Party Package B',
    'All Non-Coffee Drinks',
    'Party Package B',
    jsonb_build_object(
        'beverage_type', 'All Non-Coffee Drinks',
        'servings', 100,
        'onsite_preparation_percent', 70,
        'premade_percent', 30,
        'cup_size_ml', 500,
        'iced_cup_size_oz', 22,
        'coffee_flavor_options', 0,
        'non_coffee_flavor_options', 5,
        'service_hours', 3,
        'onsite_baristas', 2
    ),
    12500.00,
    TRUE,
    FALSE
)
ON CONFLICT (name) DO NOTHING;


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
    'Party Package C',
    'Mixed Coffee and Non-Coffee Drinks',
    'Party Package C',
    jsonb_build_object(
        'beverage_type', 'Mixed Coffee and Non-Coffee Drinks',
        'servings', 100,
        'onsite_preparation_percent', 60,
        'premade_percent', 40,
        'cup_size_ml', 500,
        'iced_cup_size_oz', 22,
        'coffee_flavor_options', 3,
        'non_coffee_flavor_options', 3,
        'service_hours', 3,
        'onsite_baristas', 2
    ),
    13500.00,
    TRUE,
    FALSE
)
ON CONFLICT (name) DO NOTHING;

COMMIT;