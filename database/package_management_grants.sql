GRANT SELECT (image_data) ON public.packages TO dnb_public;

GRANT INSERT (name, description, booking_purpose, details_json, base_price, image_data, is_active, is_bookable),
      UPDATE (name, description, details_json, base_price, image_data, is_active, is_bookable)
ON public.packages TO dnb_admin;
