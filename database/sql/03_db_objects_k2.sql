-- =====================================================================
-- FUTSAL MEDAN - DIREKTORI & BOOKING LAPANGAN FUTSAL KOTA MEDAN
-- File: 03_db_objects_k2.sql (Views, Stored Functions, Triggers, Roles & RLS)
-- =====================================================================

-- ---------------------------------------------------------------------
-- 0. SEQUENCE GENERATOR UNTUK BOOKING CODE
-- ---------------------------------------------------------------------
CREATE SEQUENCE IF NOT EXISTS seq_booking_code START WITH 1000 INCREMENT BY 1;

-- ---------------------------------------------------------------------
-- 1. VIEWS UNTUK ENDPOINT API
-- ---------------------------------------------------------------------

-- View 1: vw_courts_detail
-- Menggabungkan data lapangan futsal lengkap, master lookup, agregasi fasilitas, rating internal, dan jadwal booking aktif
CREATE OR REPLACE VIEW vw_courts_detail AS
WITH court_facs AS (
    SELECT
        cf.court_id,
        ARRAY_AGG(f.facility_id ORDER BY f.facility_id) AS facility_ids,
        JSONB_AGG(jsonb_build_object('facility_id', f.facility_id, 'facility_name', f.facility_name) ORDER BY f.facility_name) AS facilities_json,
        STRING_AGG(f.facility_name, ', ' ORDER BY f.facility_name) AS facilities_text
    FROM court_facilities cf
    JOIN facilities f ON f.facility_id = cf.facility_id
    GROUP BY cf.court_id
),
court_revs AS (
    SELECT
        b.court_id,
        ROUND(AVG(r.rating)::numeric, 2) AS internal_avg_rating,
        COUNT(r.review_id)::int AS internal_review_count
    FROM bookings b
    JOIN reviews r ON r.booking_id = b.booking_id
    GROUP BY b.court_id
),
active_booking AS (
    SELECT DISTINCT ON (court_id)
        court_id,
        booking_date AS active_booking_date,
        start_time AS active_booking_start_time,
        end_time AS active_booking_end_time,
        status AS active_booking_status
    FROM bookings
    WHERE status IN ('ongoing', 'confirmed', 'pending')
      AND booking_date >= CURRENT_DATE
    ORDER BY
        court_id,
        CASE status WHEN 'ongoing' THEN 1 WHEN 'confirmed' THEN 2 ELSE 3 END,
        booking_date ASC,
        start_time ASC
)
SELECT
    c.court_id,
    c.court_code,
    c.user_id,
    u.email AS user_email,
    c.court_name,
    c.venue_name,
    c.gmaps_rating,
    c.gmaps_review_count,
    c.address,
    c.latitude,
    c.longitude,
    c.phone_number,
    c.hourly_rate_idr,
    c.open_time,
    c.close_time,
    c.availability_status,
    c.version,
    c.price_category_id,
    pc.category_name AS price_category_name,
    pc.min_rate_idr AS price_category_min,
    pc.max_rate_idr AS price_category_max,
    c.district_id,
    d.district_code,
    d.district_name,
    c.surface_id,
    st.surface_code,
    st.surface_name,
    COALESCE(cf.facility_ids, '{}'::int[]) AS facility_ids,
    COALESCE(cf.facilities_json, '[]'::jsonb) AS facilities_json,
    COALESCE(cf.facilities_text, '') AS facilities_text,
    COALESCE(cr.internal_avg_rating, 0.0) AS internal_avg_rating,
    COALESCE(cr.internal_review_count, 0) AS internal_review_count,
    ab.active_booking_date,
    ab.active_booking_start_time,
    ab.active_booking_end_time,
    ab.active_booking_status
FROM courts c
LEFT JOIN users u ON u.user_id = c.user_id
LEFT JOIN price_categories pc ON pc.category_id = c.price_category_id
LEFT JOIN districts d ON d.district_id = c.district_id
LEFT JOIN surface_types st ON st.surface_id = c.surface_id
LEFT JOIN court_facs cf ON cf.court_id = c.court_id
LEFT JOIN court_revs cr ON cr.court_id = c.court_id
LEFT JOIN active_booking ab ON ab.court_id = c.court_id;

-- View 2: vw_bookings_detail
-- Menggabungkan data bookings dengan penyewa, lapangan, kecamatan, jenis lantai, durasi jam & total harga, kontak terkini, dan review
CREATE OR REPLACE VIEW vw_bookings_detail AS
SELECT
    b.booking_id,
    b.booking_code,
    b.customer_id,
    u.full_name AS customer_name,
    u.email AS customer_email,
    u.phone_number AS customer_phone,
    u.is_verified AS customer_verified,
    b.court_id,
    c.court_code,
    c.court_name,
    c.venue_name,
    c.phone_number AS court_phone,
    c.address AS court_address,
    d.district_name,
    st.surface_name,
    b.booking_date,
    b.start_time,
    b.end_time,
    b.duration_hours,
    b.hourly_rate_idr,
    b.total_price_idr,
    b.team_name,
    b.player_count,
    b.notes,
    b.status,
    b.cancel_reason,
    b.cancelled_at,
    b.version,
    r.review_id,
    r.rating AS review_rating,
    r.review_text,
    r.created_at AS reviewed_at,
    lc.contact_id AS latest_contact_id,
    lc.confirmation_status AS latest_contact_status,
    lc.preferred_channel AS latest_contact_channel,
    lc.contact_phone AS latest_contact_phone,
    lc.created_at AS latest_contact_at,
    COALESCE(cc.contact_count, 0) AS contact_count
FROM bookings b
JOIN users u ON u.user_id = b.customer_id
JOIN courts c ON c.court_id = b.court_id
JOIN districts d ON d.district_id = c.district_id
JOIN surface_types st ON st.surface_id = c.surface_id
LEFT JOIN reviews r ON r.booking_id = b.booking_id
LEFT JOIN LATERAL (
    SELECT bc.contact_id, bc.confirmation_status, bc.preferred_channel, bc.contact_phone, bc.created_at
    FROM booking_contacts bc
    WHERE bc.booking_id = b.booking_id
    ORDER BY bc.created_at DESC
    LIMIT 1
) lc ON TRUE
LEFT JOIN LATERAL (
    SELECT COUNT(*)::int AS contact_count
    FROM booking_contacts bc2
    WHERE bc2.booking_id = b.booking_id
) cc ON TRUE;

-- ---------------------------------------------------------------------
-- 2. STORED FUNCTIONS (TRANSAKSIONAL, FOR UPDATE, OPTIMISTIC LOCKING)
-- ---------------------------------------------------------------------

-- Function 1: fn_create_booking
-- Membuat booking lapangan futsal per jam secara atomik dengan lock baris court & cek jam operasional
CREATE OR REPLACE FUNCTION fn_create_booking(
    p_customer_id BIGINT,
    p_court_id INT,
    p_booking_date DATE,
    p_start_time TIME,
    p_end_time TIME,
    p_player_count SMALLINT DEFAULT 10,
    p_team_name VARCHAR DEFAULT NULL,
    p_notes TEXT DEFAULT NULL
)
RETURNS TABLE(
    out_booking_id INT,
    out_booking_code VARCHAR,
    out_duration_hours INT,
    out_total_price_idr NUMERIC
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_court RECORD;
    v_booking_code VARCHAR(20);
    v_new_id INT;
    v_duration INT;
    v_total NUMERIC(14,2);
BEGIN
    IF p_end_time <= p_start_time THEN
        RAISE EXCEPTION 'Jam selesai harus lebih besar dari jam mulai.' USING ERRCODE = 'P0001';
    END IF;

    IF p_player_count IS NULL OR p_player_count <= 0 THEN
        RAISE EXCEPTION 'Jumlah pemain minimal 1 orang.' USING ERRCODE = 'P0002';
    END IF;

    -- Lock baris court untuk mencegah race condition
    SELECT court_id, hourly_rate_idr, open_time, close_time, availability_status
    INTO v_court
    FROM courts
    WHERE court_id = p_court_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Lapangan futsal dengan ID % tidak ditemukan.', p_court_id USING ERRCODE = 'P0003';
    END IF;

    IF p_start_time < v_court.open_time OR p_end_time > v_court.close_time THEN
        RAISE EXCEPTION 'Jam booking di luar jam operasional lapangan (% - %).', v_court.open_time, v_court.close_time USING ERRCODE = 'P0004';
    END IF;

    v_booking_code := 'FUTB-' || TO_CHAR(CURRENT_DATE, 'YYYY') || '-' || LPAD(nextval('seq_booking_code')::text, 4, '0');

    -- Insert (Constraint ex_bookings_court_no_overlap otomatis menolak bentrok jam dengan SQLSTATE 23P01)
    INSERT INTO bookings (
        booking_code, customer_id, court_id, booking_date, start_time, end_time,
        hourly_rate_idr, team_name, player_count, notes, status
    )
    VALUES (
        v_booking_code, p_customer_id, p_court_id, p_booking_date, p_start_time, p_end_time,
        v_court.hourly_rate_idr, p_team_name, p_player_count, p_notes, 'pending'
    )
    RETURNING booking_id, duration_hours, total_price_idr
    INTO v_new_id, v_duration, v_total;

    -- Sinkronkan status lapangan jika saat ini masih Tersedia
    IF v_court.availability_status = 'Tersedia' THEN
        UPDATE courts
        SET availability_status = 'Booked',
            version = version + 1
        WHERE court_id = p_court_id;
    END IF;

    RETURN QUERY SELECT v_new_id, v_booking_code, v_duration, v_total;
END;
$$;

-- Function 2: fn_update_booking_status
-- Mengubah status booking dengan Optimistic Locking (version) & sinkronisasi status lapangan
CREATE OR REPLACE FUNCTION fn_update_booking_status(
    p_booking_id INT,
    p_expected_version INT,
    p_new_status VARCHAR,
    p_cancel_reason TEXT DEFAULT NULL,
    p_changed_by BIGINT DEFAULT NULL
)
RETURNS TABLE(
    out_booking_id INT,
    out_status VARCHAR,
    out_version INT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_curr RECORD;
    v_new_ver INT;
    v_has_ongoing BOOLEAN;
    v_has_pending_or_confirmed BOOLEAN;
    v_target_court_status VARCHAR(25);
BEGIN
    SELECT booking_id, court_id, status, version
    INTO v_curr
    FROM bookings
    WHERE booking_id = p_booking_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Reservasi dengan ID % tidak ditemukan.', p_booking_id USING ERRCODE = 'P0003';
    END IF;

    IF v_curr.version <> p_expected_version THEN
        RAISE EXCEPTION 'OPTIMISTIC_LOCK_CONFLICT: Data reservasi telah diperbarui oleh pengguna lain.' USING ERRCODE = '40001';
    END IF;

    -- Validasi transisi status
    IF v_curr.status = 'completed' OR v_curr.status = 'cancelled' THEN
        RAISE EXCEPTION 'Reservasi berstatus % tidak dapat diubah lagi.', v_curr.status USING ERRCODE = 'P0005';
    END IF;

    IF v_curr.status = 'pending' AND p_new_status NOT IN ('confirmed', 'cancelled') THEN
        RAISE EXCEPTION 'Dari status pending hanya boleh ke confirmed atau cancelled.' USING ERRCODE = 'P0005';
    END IF;

    IF v_curr.status = 'confirmed' AND p_new_status NOT IN ('ongoing', 'completed', 'cancelled') THEN
        RAISE EXCEPTION 'Dari status confirmed hanya boleh ke ongoing, completed, atau cancelled.' USING ERRCODE = 'P0005';
    END IF;

    IF v_curr.status = 'ongoing' AND p_new_status NOT IN ('completed', 'cancelled') THEN
        RAISE EXCEPTION 'Dari status ongoing hanya boleh ke completed atau cancelled.' USING ERRCODE = 'P0005';
    END IF;

    UPDATE bookings
    SET status = p_new_status,
        cancel_reason = CASE WHEN p_new_status = 'cancelled' THEN COALESCE(p_cancel_reason, cancel_reason) ELSE cancel_reason END,
        cancelled_at = CASE WHEN p_new_status = 'cancelled' THEN CURRENT_TIMESTAMP ELSE cancelled_at END,
        version = version + 1
    WHERE booking_id = p_booking_id
    RETURNING version INTO v_new_ver;

    -- Sinkronkan status ketersediaan lapangan berdasarkan booking aktif tersisa
    SELECT
        EXISTS (SELECT 1 FROM bookings WHERE court_id = v_curr.court_id AND status = 'ongoing'),
        EXISTS (SELECT 1 FROM bookings WHERE court_id = v_curr.court_id AND status IN ('pending', 'confirmed'))
    INTO v_has_ongoing, v_has_pending_or_confirmed;

    IF v_has_ongoing THEN
        v_target_court_status := 'Sedang Dipakai';
    ELSIF v_has_pending_or_confirmed THEN
        v_target_court_status := 'Booked';
    ELSE
        v_target_court_status := 'Tersedia';
    END IF;

    UPDATE courts
    SET availability_status = v_target_court_status,
        version = version + 1
    WHERE court_id = v_curr.court_id;

    RETURN QUERY SELECT p_booking_id, p_new_status, v_new_ver;
END;
$$;

-- ---------------------------------------------------------------------
-- 3. BUSINESS RULE & AUDIT TRIGGERS
-- ---------------------------------------------------------------------

-- Trigger A: Hanya boleh memberi review jika booking berstatus 'completed'
CREATE OR REPLACE FUNCTION fn_trg_reviews_only_completed()
RETURNS TRIGGER AS $$
DECLARE
    v_status VARCHAR(20);
BEGIN
    SELECT status INTO v_status FROM bookings WHERE booking_id = NEW.booking_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Booking ID % tidak ditemukan.', NEW.booking_id USING ERRCODE = 'P0003';
    END IF;
    IF v_status <> 'completed' THEN
        RAISE EXCEPTION 'Ulasan hanya dapat diberikan setelah jadwal bermain selesai (status completed).' USING ERRCODE = 'P0001';
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_reviews_only_completed ON reviews;
CREATE TRIGGER trg_reviews_only_completed
BEFORE INSERT ON reviews
FOR EACH ROW
EXECUTE FUNCTION fn_trg_reviews_only_completed();

-- Trigger B: Audit Log untuk bookings & courts
CREATE OR REPLACE FUNCTION fn_trg_audit_log()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_entity_type VARCHAR(30);
    v_entity_id INT;
    v_old_status VARCHAR(20) := NULL;
    v_new_status VARCHAR(20) := NULL;
    v_old_data JSONB := NULL;
    v_new_data JSONB := NULL;
    v_actor BIGINT := NULL;
BEGIN
    BEGIN
        v_actor := NULLIF(current_setting('app.current_user_id', true), '')::bigint;
    EXCEPTION WHEN OTHERS THEN
        v_actor := NULL;
    END;

    IF TG_TABLE_NAME = 'bookings' THEN
        v_entity_type := 'booking';
        v_entity_id := COALESCE(NEW.booking_id, OLD.booking_id);
        IF TG_OP <> 'INSERT' THEN
            v_old_status := OLD.status;
            v_old_data := to_jsonb(OLD);
        END IF;
        IF TG_OP <> 'DELETE' THEN
            v_new_status := NEW.status;
            v_new_data := to_jsonb(NEW);
        END IF;
    ELSIF TG_TABLE_NAME = 'courts' THEN
        v_entity_type := 'court';
        v_entity_id := COALESCE(NEW.court_id, OLD.court_id);
        IF TG_OP <> 'INSERT' THEN
            v_old_status := OLD.availability_status;
            v_old_data := to_jsonb(OLD);
        END IF;
        IF TG_OP <> 'DELETE' THEN
            v_new_status := NEW.availability_status;
            v_new_data := to_jsonb(NEW);
        END IF;
    ELSIF TG_TABLE_NAME = 'booking_contacts' THEN
        v_entity_type := 'booking_contact';
        v_entity_id := COALESCE(NEW.contact_id, OLD.contact_id)::int;
        IF TG_OP <> 'INSERT' THEN
            v_old_status := OLD.confirmation_status;
            v_old_data := to_jsonb(OLD);
        END IF;
        IF TG_OP <> 'DELETE' THEN
            v_new_status := NEW.confirmation_status;
            v_new_data := to_jsonb(NEW);
        END IF;
    ELSIF TG_TABLE_NAME = 'users' THEN
        v_entity_type := 'user';
        v_entity_id := COALESCE(NEW.user_id, OLD.user_id)::int;
        IF TG_OP = 'UPDATE' AND OLD.is_verified IS NOT DISTINCT FROM NEW.is_verified THEN
            RETURN NEW;
        END IF;
        IF TG_OP <> 'INSERT' THEN
            v_old_status := CASE WHEN OLD.is_verified THEN 'verified' ELSE 'unverified' END;
            v_old_data := to_jsonb(OLD) - 'password_hash';
        END IF;
        IF TG_OP <> 'DELETE' THEN
            v_new_status := CASE WHEN NEW.is_verified THEN 'verified' ELSE 'unverified' END;
            v_new_data := to_jsonb(NEW) - 'password_hash';
        END IF;
    END IF;

    INSERT INTO audit_logs (entity_type, entity_id, action, old_status, new_status, old_data, new_data, changed_by)
    VALUES (v_entity_type, v_entity_id, TG_OP, v_old_status, v_new_status, v_old_data, v_new_data, v_actor);

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_bookings_audit_log ON bookings;
CREATE TRIGGER trg_bookings_audit_log
AFTER INSERT OR UPDATE OR DELETE ON bookings
FOR EACH ROW
EXECUTE FUNCTION fn_trg_audit_log();

DROP TRIGGER IF EXISTS trg_courts_audit_log ON courts;
CREATE TRIGGER trg_courts_audit_log
AFTER INSERT OR UPDATE OR DELETE ON courts
FOR EACH ROW
EXECUTE FUNCTION fn_trg_audit_log();

DROP TRIGGER IF EXISTS trg_booking_contacts_audit_log ON booking_contacts;
CREATE TRIGGER trg_booking_contacts_audit_log
AFTER INSERT OR UPDATE OR DELETE ON booking_contacts
FOR EACH ROW
EXECUTE FUNCTION fn_trg_audit_log();

DROP TRIGGER IF EXISTS trg_users_verification_audit_log ON users;
CREATE TRIGGER trg_users_verification_audit_log
AFTER UPDATE ON users
FOR EACH ROW
EXECUTE FUNCTION fn_trg_audit_log();

-- ---------------------------------------------------------------------
-- 4. ROLES & ROW LEVEL SECURITY (LEAST PRIVILEGE)
-- ---------------------------------------------------------------------
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_futsal_admin') THEN
        CREATE ROLE role_futsal_admin NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'role_futsal_mobile') THEN
        CREATE ROLE role_futsal_mobile NOLOGIN;
    END IF;
END
$$;

GRANT USAGE ON SCHEMA public TO role_futsal_admin, role_futsal_mobile;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO role_futsal_admin, role_futsal_mobile;

GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO role_futsal_admin;
GRANT SELECT ON vw_courts_detail, vw_bookings_detail TO role_futsal_admin, role_futsal_mobile;

GRANT SELECT, INSERT, UPDATE ON users, courts, court_facilities, bookings, booking_contacts, reviews TO role_futsal_mobile;
GRANT SELECT ON price_categories, districts, surface_types, facilities TO role_futsal_mobile;
REVOKE ALL ON audit_logs FROM role_futsal_mobile;

-- Policies untuk role_futsal_admin (Full access)
DO $$
DECLARE
    tbl TEXT;
BEGIN
    FOREACH tbl IN ARRAY ARRAY[
        'users', 'price_categories', 'districts', 'surface_types', 'facilities',
        'courts', 'court_facilities', 'bookings', 'booking_contacts', 'reviews', 'audit_logs'
    ]
    LOOP
        EXECUTE format('DROP POLICY IF EXISTS pol_admin_all_%I ON public.%I', tbl, tbl);
        EXECUTE format('CREATE POLICY pol_admin_all_%I ON public.%I FOR ALL TO role_futsal_admin USING (true) WITH CHECK (true)', tbl, tbl);
    END LOOP;
END
$$;

-- Policies untuk role_futsal_mobile (Public read + scoped write)
DO $$
DECLARE
    tbl TEXT;
BEGIN
    FOREACH tbl IN ARRAY ARRAY['price_categories', 'districts', 'surface_types', 'facilities', 'courts', 'court_facilities', 'reviews']
    LOOP
        EXECUTE format('DROP POLICY IF EXISTS pol_mobile_read_%I ON public.%I', tbl, tbl);
        EXECUTE format('CREATE POLICY pol_mobile_read_%I ON public.%I FOR SELECT TO role_futsal_mobile USING (true)', tbl, tbl);
    END LOOP;
END
$$;

DROP POLICY IF EXISTS pol_mobile_users_select ON public.users;
CREATE POLICY pol_mobile_users_select ON public.users FOR SELECT TO role_futsal_mobile USING (true);

DROP POLICY IF EXISTS pol_mobile_users_insert ON public.users;
CREATE POLICY pol_mobile_users_insert ON public.users FOR INSERT TO role_futsal_mobile WITH CHECK (role = 'penyewa');

DROP POLICY IF EXISTS pol_mobile_users_update ON public.users;
CREATE POLICY pol_mobile_users_update ON public.users FOR UPDATE TO role_futsal_mobile
    USING (user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint)
    WITH CHECK (user_id = NULLIF(current_setting('app.current_user_id', true), '')::bigint);

DROP POLICY IF EXISTS pol_mobile_bookings_all ON public.bookings;
CREATE POLICY pol_mobile_bookings_all ON public.bookings FOR ALL TO role_futsal_mobile
    USING (true)
    WITH CHECK (true);

DROP POLICY IF EXISTS pol_mobile_contacts_all ON public.booking_contacts;
CREATE POLICY pol_mobile_contacts_all ON public.booking_contacts FOR ALL TO role_futsal_mobile
    USING (true)
    WITH CHECK (true);

DROP POLICY IF EXISTS pol_mobile_reviews_insert ON public.reviews;
CREATE POLICY pol_mobile_reviews_insert ON public.reviews FOR INSERT TO role_futsal_mobile
    WITH CHECK (true);
