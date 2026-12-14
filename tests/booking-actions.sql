\set ON_ERROR_STOP on
BEGIN;
CREATE TEMP TABLE booking_actions_original AS SELECT * FROM public.bookings;
DO $$
#variable_conflict use_variable
DECLARE
    admin_id integer;
    package_id integer;
    booking_id bigint;
    feedback_id bigint;
    booking_ref text;
    booking_status text;
BEGIN
    SELECT a.admin_id INTO STRICT admin_id FROM public.admins a WHERE is_active ORDER BY a.admin_id LIMIT 1;
    SELECT p.id INTO STRICT package_id FROM public.packages p WHERE is_active AND is_bookable ORDER BY p.id LIMIT 1;
    IF EXISTS (SELECT 1 FROM public.bookings WHERE preferred_date = '2093-07-13')
        OR EXISTS (SELECT 1 FROM public.booking_unavailable_dates WHERE unavailable_date = '2093-07-13') THEN
        RAISE EXCEPTION 'Test date is in use; refusing to run.';
    END IF;
    FOREACH booking_status IN ARRAY ARRAY['Pending', 'Confirmed', 'Cancelled', 'Completed', 'Rejected'] LOOP
        INSERT INTO public.bookings(package_id, full_name, contact_number, email, booking_purpose,
            preferred_date, preferred_time, guest_count, status, submission_key, request_hash)
        VALUES(package_id, 'Booking Actions Verification', '+639171234567', 'verification@example.com',
            'Rollback verification', '2093-07-13', '10:00', 20, booking_status,
            md5(random()::text) || md5(random()::text), repeat('e',64))
        RETURNING id, booking_reference INTO booking_id, booking_ref;
        IF booking_status IN ('Pending', 'Confirmed') THEN
            BEGIN
                CALL public.sp_archive_booking(booking_id, admin_id);
                RAISE EXCEPTION SQLSTATE 'P9999' USING MESSAGE = 'Invalid archive accepted.';
            EXCEPTION WHEN SQLSTATE 'P0001' THEN NULL; END;
            CALL public.sp_update_booking(booking_id, admin_id, 'Corrected Verification', '+639171234567',
                'verification@example.com', package_id, 'Rollback verification', '2093-07-13',
                '11:00', '14:00', 'Verification address', 21, '');
            CALL public.sp_update_booking_status(booking_id, 'Cancelled', admin_id);
            IF NOT EXISTS (SELECT 1 FROM public.bookings b WHERE b.id=booking_id AND status='Cancelled' AND guest_count=21) THEN
                RAISE EXCEPTION 'Edit or cancellation failed.';
            END IF;
            UPDATE public.bookings SET status=booking_status WHERE id=booking_id;
        END IF;
        IF booking_status IN ('Cancelled', 'Completed') THEN
            CALL public.sp_archive_booking(booking_id, admin_id);
            IF NOT EXISTS (SELECT 1 FROM public.bookings b WHERE b.id=booking_id AND is_archived) THEN
                RAISE EXCEPTION 'Archived booking was not retained.';
            END IF;
            CALL public.sp_restore_booking(booking_id, admin_id);
        END IF;
        INSERT INTO public.feedback(customer_name, feedback_type, rating, message, booking_id, package_id)
        VALUES('Verification Feedback', 'party_package_experience', 5, 'Retain this feedback', booking_id, package_id)
        RETURNING public.feedback.feedback_id INTO feedback_id;
        CALL public.sp_delete_booking(booking_id, admin_id);
        IF EXISTS (SELECT 1 FROM public.bookings b WHERE b.id=booking_id)
            OR NOT EXISTS (SELECT 1 FROM public.feedback f WHERE f.feedback_id=feedback_id AND f.booking_id IS NULL)
            OR NOT EXISTS (SELECT 1 FROM public.audit_logs a WHERE a.booking_reference=booking_ref AND action='DELETE'
                AND a.admin_id=admin_id AND a.booking_id IS NULL AND action_at IS NOT NULL) THEN
            RAISE EXCEPTION 'Deletion, retained feedback or surviving audit failed.';
        END IF;
        BEGIN
            CALL public.sp_delete_booking(booking_id, admin_id);
            RAISE EXCEPTION SQLSTATE 'P9999' USING MESSAGE = 'Duplicate deletion accepted.';
        EXCEPTION WHEN SQLSTATE 'P0001' THEN NULL; END;
    END LOOP;
    IF EXISTS ((SELECT * FROM public.bookings EXCEPT SELECT * FROM booking_actions_original)
        UNION ALL (SELECT * FROM booking_actions_original EXCEPT SELECT * FROM public.bookings)) THEN
        RAISE EXCEPTION 'Original bookings changed.';
    END IF;
END $$;
ROLLBACK;
\echo PASS: edits/cancellation, restricted archive, all-status deletion, duplicate rejection, retained feedback and audit; all rows rolled back.
