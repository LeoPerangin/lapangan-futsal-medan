-- =====================================================================
-- FUTSAL MEDAN - DIREKTORI & BOOKING LAPANGAN FUTSAL KOTA MEDAN
-- 01_schema_ddl.sql : Skema 3NF PostgreSQL 16 / Supabase
-- =====================================================================

-- 0. Ekstensi Wajib
CREATE EXTENSION IF NOT EXISTS btree_gist;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- Fungsi umum updated_at trigger
CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- ---------------------------------------------------------------------
-- 1. Tabel users
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone_number VARCHAR(20) NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'penyewa',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    is_verified BOOLEAN NOT NULL DEFAULT FALSE,
    verified_at TIMESTAMPTZ NULL,
    verified_by BIGINT NULL,
    verification_note TEXT NULL,
    last_login_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT chk_users_role CHECK (role IN ('admin', 'penyewa', 'pengelola')),
    CONSTRAINT chk_users_email_lower CHECK (email = LOWER(TRIM(email))),
    CONSTRAINT chk_users_phone CHECK (phone_number IS NULL OR phone_number ~ '^[1-9][0-9]{8,14}$'),
    CONSTRAINT fk_users_verified_by FOREIGN KEY (verified_by) REFERENCES users(user_id) ON DELETE SET NULL
);

DROP TRIGGER IF EXISTS trg_users_updated_at ON users;
CREATE TRIGGER trg_users_updated_at
BEFORE UPDATE ON users
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

-- ---------------------------------------------------------------------
-- 2. Tabel price_categories (Kategori Harga Per Jam)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS price_categories (
    category_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    min_rate_idr NUMERIC(12,2) NOT NULL DEFAULT 0,
    max_rate_idr NUMERIC(12,2) NULL,
    description TEXT NULL,
    CONSTRAINT uq_price_category_name UNIQUE (category_name),
    CONSTRAINT chk_price_category_min CHECK (min_rate_idr >= 0)
);

-- ---------------------------------------------------------------------
-- 3. Tabel districts (Kecamatan di Kota Medan)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS districts (
    district_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    district_code VARCHAR(10) NOT NULL,
    district_name VARCHAR(150) NOT NULL,
    CONSTRAINT uq_districts_code UNIQUE (district_code),
    CONSTRAINT chk_districts_code CHECK (district_code ~ '^KEC-[0-9]{2,3}$')
);

-- ---------------------------------------------------------------------
-- 4. Tabel surface_types (Jenis Lantai / Rumput Lapangan)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS surface_types (
    surface_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    surface_code VARCHAR(10) NOT NULL,
    surface_name VARCHAR(100) NOT NULL,
    CONSTRAINT uq_surface_code UNIQUE (surface_code),
    CONSTRAINT chk_surface_code CHECK (surface_code ~ '^LNT-[0-9]{2,3}$')
);

-- ---------------------------------------------------------------------
-- 5. Tabel facilities (Fasilitas Lapangan Futsal)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS facilities (
    facility_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    facility_name VARCHAR(60) NOT NULL,
    CONSTRAINT uq_facility_name UNIQUE (facility_name)
);

-- ---------------------------------------------------------------------
-- 6. Tabel courts (Lapangan Futsal Medan)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS courts (
    court_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    court_code VARCHAR(10) NOT NULL,
    user_id BIGINT NULL,
    court_name VARCHAR(150) NOT NULL,
    venue_name VARCHAR(150) NOT NULL,
    gmaps_rating NUMERIC(2,1) NOT NULL DEFAULT 0.0,
    gmaps_review_count INT NOT NULL DEFAULT 0,
    address TEXT NOT NULL,
    latitude NUMERIC(9,6) NOT NULL,
    longitude NUMERIC(9,6) NOT NULL,
    phone_number VARCHAR(20) NULL,
    hourly_rate_idr NUMERIC(12,2) NOT NULL,
    open_time TIME NOT NULL DEFAULT '08:00:00',
    close_time TIME NOT NULL DEFAULT '23:00:00',
    availability_status VARCHAR(25) NOT NULL DEFAULT 'Tersedia',
    price_category_id INT NOT NULL,
    district_id INT NOT NULL,
    surface_id INT NOT NULL,
    version INT NOT NULL DEFAULT 1,
    CONSTRAINT uq_courts_code UNIQUE (court_code),
    CONSTRAINT uq_courts_phone UNIQUE (phone_number),
    CONSTRAINT chk_courts_code CHECK (court_code ~ '^FUT-[0-9]{3,4}$'),
    CONSTRAINT chk_courts_phone CHECK (phone_number IS NULL OR phone_number ~ '^62[0-9]{8,13}$'),
    CONSTRAINT chk_courts_rating CHECK (gmaps_rating >= 0.0 AND gmaps_rating <= 5.0),
    CONSTRAINT chk_courts_review_count CHECK (gmaps_review_count >= 0),
    CONSTRAINT chk_courts_rate CHECK (hourly_rate_idr >= 0),
    CONSTRAINT chk_courts_hours CHECK (close_time > open_time),
    CONSTRAINT chk_courts_status CHECK (availability_status IN ('Tersedia', 'Sedang Dipakai', 'Booked')),
    CONSTRAINT fk_courts_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    CONSTRAINT fk_courts_price_category FOREIGN KEY (price_category_id) REFERENCES price_categories(category_id) ON DELETE RESTRICT,
    CONSTRAINT fk_courts_district FOREIGN KEY (district_id) REFERENCES districts(district_id) ON DELETE RESTRICT,
    CONSTRAINT fk_courts_surface FOREIGN KEY (surface_id) REFERENCES surface_types(surface_id) ON DELETE RESTRICT
);

-- ---------------------------------------------------------------------
-- 7. Tabel court_facilities (Relasi M:N Lapangan <-> Fasilitas)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS court_facilities (
    court_id INT NOT NULL,
    facility_id INT NOT NULL,
    PRIMARY KEY (court_id, facility_id),
    CONSTRAINT fk_court_facilities_court FOREIGN KEY (court_id) REFERENCES courts(court_id) ON DELETE CASCADE,
    CONSTRAINT fk_court_facilities_facility FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE RESTRICT
);

-- ---------------------------------------------------------------------
-- 8. Tabel bookings (Reservasi Per Jam + Anti Double-Booking)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    booking_code VARCHAR(20) NOT NULL,
    customer_id BIGINT NOT NULL,
    court_id INT NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    duration_hours INT GENERATED ALWAYS AS ((EXTRACT(EPOCH FROM (end_time - start_time)) / 3600)::int) STORED,
    hourly_rate_idr NUMERIC(12,2) NOT NULL,
    total_price_idr NUMERIC(14,2) GENERATED ALWAYS AS (((EXTRACT(EPOCH FROM (end_time - start_time)) / 3600)::int) * hourly_rate_idr) STORED,
    team_name VARCHAR(100) NULL,
    player_count SMALLINT NOT NULL DEFAULT 10,
    notes TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    cancel_reason TEXT NULL,
    cancelled_at TIMESTAMPTZ NULL,
    version INT NOT NULL DEFAULT 1,
    CONSTRAINT uq_bookings_code UNIQUE (booking_code),
    CONSTRAINT chk_bookings_times CHECK (end_time > start_time),
    CONSTRAINT chk_bookings_players CHECK (player_count > 0),
    CONSTRAINT chk_bookings_rate CHECK (hourly_rate_idr >= 0),
    CONSTRAINT chk_bookings_status CHECK (status IN ('pending', 'confirmed', 'ongoing', 'completed', 'cancelled')),
    CONSTRAINT fk_bookings_customer FOREIGN KEY (customer_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_court FOREIGN KEY (court_id) REFERENCES courts(court_id) ON DELETE RESTRICT,
    CONSTRAINT ex_bookings_court_no_overlap EXCLUDE USING gist (
        court_id WITH =,
        tsrange((booking_date + start_time), (booking_date + end_time), '[)') WITH &&
    ) WHERE (status NOT IN ('cancelled'))
);

-- ---------------------------------------------------------------------
-- 9. Tabel booking_contacts (Komunikasi Penyewa <-> Pengelola/Admin)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS booking_contacts (
    contact_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    booking_id INT NOT NULL,
    customer_id BIGINT NOT NULL,
    court_id INT NOT NULL,
    contact_phone VARCHAR(20) NOT NULL,
    contact_email VARCHAR(100) NULL,
    preferred_channel VARCHAR(20) NOT NULL DEFAULT 'whatsapp',
    sender_role VARCHAR(20) NOT NULL DEFAULT 'penyewa',
    inquiry_message TEXT NOT NULL,
    confirmation_status VARCHAR(20) NOT NULL DEFAULT 'unverified',
    confirmed_by BIGINT NULL,
    confirmed_at TIMESTAMPTZ NULL,
    admin_note TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_booking_contacts_phone CHECK (contact_phone ~ '^[1-9][0-9]{8,14}$'),
    CONSTRAINT chk_booking_contacts_channel CHECK (preferred_channel IN ('whatsapp', 'phone', 'email')),
    CONSTRAINT chk_booking_contacts_sender_role CHECK (sender_role IN ('penyewa', 'pengelola', 'admin')),
    CONSTRAINT chk_booking_contacts_status CHECK (confirmation_status IN ('unverified', 'contacted', 'confirmed')),
    CONSTRAINT fk_booking_contacts_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_contacts_customer FOREIGN KEY (customer_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_booking_contacts_court FOREIGN KEY (court_id) REFERENCES courts(court_id) ON DELETE RESTRICT,
    CONSTRAINT fk_booking_contacts_confirmed_by FOREIGN KEY (confirmed_by) REFERENCES users(user_id) ON DELETE SET NULL
);

DROP TRIGGER IF EXISTS trg_booking_contacts_updated_at ON booking_contacts;
CREATE TRIGGER trg_booking_contacts_updated_at
BEFORE UPDATE ON booking_contacts
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

-- ---------------------------------------------------------------------
-- 10. Tabel reviews (Ulasan Lapangan Setelah Main Selesai)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    review_id INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    booking_id INT NOT NULL,
    rating INT NOT NULL,
    review_text TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_reviews_booking UNIQUE (booking_id),
    CONSTRAINT chk_reviews_rating CHECK (rating >= 1 AND rating <= 5),
    CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 11. Tabel audit_logs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    audit_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    entity_type VARCHAR(30) NOT NULL,
    entity_id INT NOT NULL,
    action VARCHAR(10) NOT NULL,
    old_status VARCHAR(20) NULL,
    new_status VARCHAR(20) NULL,
    old_data JSONB NULL,
    new_data JSONB NULL,
    changed_by BIGINT NULL,
    changed_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_audit_logs_entity CHECK (entity_type IN ('booking', 'court', 'booking_contact', 'user')),
    CONSTRAINT chk_audit_logs_action CHECK (action IN ('INSERT', 'UPDATE', 'DELETE')),
    CONSTRAINT fk_audit_changed_by FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- =====================================================================
-- INDEKS PERFORMA & PENCARIAN
-- =====================================================================
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);
CREATE INDEX IF NOT EXISTS idx_users_phone ON users(phone_number);
CREATE INDEX IF NOT EXISTS idx_users_verified ON users(is_verified);

CREATE INDEX IF NOT EXISTS idx_courts_status ON courts(availability_status);
CREATE INDEX IF NOT EXISTS idx_courts_category ON courts(price_category_id);
CREATE INDEX IF NOT EXISTS idx_courts_district ON courts(district_id);
CREATE INDEX IF NOT EXISTS idx_courts_surface ON courts(surface_id);
CREATE INDEX IF NOT EXISTS idx_courts_hourly_rate ON courts(hourly_rate_idr);
CREATE INDEX IF NOT EXISTS idx_courts_rating ON courts(gmaps_rating);
CREATE INDEX IF NOT EXISTS idx_courts_name_trgm ON courts USING gin (court_name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_courts_venue_trgm ON courts USING gin (venue_name gin_trgm_ops);

CREATE INDEX IF NOT EXISTS idx_bookings_customer ON bookings(customer_id);
CREATE INDEX IF NOT EXISTS idx_bookings_court ON bookings(court_id);
CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings(status);
CREATE INDEX IF NOT EXISTS idx_bookings_date_time ON bookings(booking_date, start_time, end_time);

CREATE INDEX IF NOT EXISTS idx_booking_contacts_booking ON booking_contacts(booking_id);
CREATE INDEX IF NOT EXISTS idx_booking_contacts_customer ON booking_contacts(customer_id);
CREATE INDEX IF NOT EXISTS idx_booking_contacts_court ON booking_contacts(court_id);
CREATE INDEX IF NOT EXISTS idx_booking_contacts_status ON booking_contacts(confirmation_status);
CREATE INDEX IF NOT EXISTS idx_booking_contacts_created ON booking_contacts(created_at DESC);

CREATE INDEX IF NOT EXISTS idx_audit_entity ON audit_logs(entity_type, entity_id);

-- =====================================================================
-- ROW LEVEL SECURITY (RLS)
-- =====================================================================
ALTER TABLE users ENABLE ROW LEVEL SECURITY;
ALTER TABLE price_categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE districts ENABLE ROW LEVEL SECURITY;
ALTER TABLE surface_types ENABLE ROW LEVEL SECURITY;
ALTER TABLE facilities ENABLE ROW LEVEL SECURITY;
ALTER TABLE courts ENABLE ROW LEVEL SECURITY;
ALTER TABLE court_facilities ENABLE ROW LEVEL SECURITY;
ALTER TABLE bookings ENABLE ROW LEVEL SECURITY;
ALTER TABLE booking_contacts ENABLE ROW LEVEL SECURITY;
ALTER TABLE reviews ENABLE ROW LEVEL SECURITY;
ALTER TABLE audit_logs ENABLE ROW LEVEL SECURITY;
