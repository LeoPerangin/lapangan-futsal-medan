-- =====================================================================
-- FUTSAL MEDAN - SEED DATA LAPANGAN FUTSAL REAL KOTA MEDAN
-- File: 02_seed_data.sql
-- Sifat: Idempoten (ON CONFLICT DO NOTHING) & 100% Dinamis Foreign Key
--
-- KREDENSIAL AKUN DEMO (Password Plaintext: Password123!):
-- 1. Admin      : admin@futsalmedan.id         (Role: admin)
-- 2. Penyewa 1  : andi@penyewa.id              (Role: penyewa)
-- 3. Penyewa 2  : rizky@penyewa.id             (Role: penyewa)
-- 4. Pengelola 1: mata.futsal@pengelola.id     (Role: pengelola - FUT-001 MaTa Futsal)
-- 5. Pengelola 2: terminal.futsal@pengelola.id (Role: pengelola - FUT-004 Terminal Futsal)
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- 1. SEED TABEL users (5 AKUN DEMO)
-- ---------------------------------------------------------------------
INSERT INTO users (full_name, email, password_hash, phone_number, role, is_active, is_verified, verified_at)
VALUES ('Administrator Futsal Medan', 'admin@futsalmedan.id', '$2y$10$MGDDYrLegxNQtTvhu8W/F.JbggC35MhF8aseJkIzP50xg4PwQ/H9S', '628116000001', 'admin', TRUE, TRUE, CURRENT_TIMESTAMP)
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (full_name, email, password_hash, phone_number, role, is_active, is_verified, verified_at)
VALUES ('Andi Pratama', 'andi@penyewa.id', '$2y$10$MGDDYrLegxNQtTvhu8W/F.JbggC35MhF8aseJkIzP50xg4PwQ/H9S', '628126001001', 'penyewa', TRUE, TRUE, CURRENT_TIMESTAMP)
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (full_name, email, password_hash, phone_number, role, is_active, is_verified, verified_at)
VALUES ('Rizky Ramadhan', 'rizky@penyewa.id', '$2y$10$MGDDYrLegxNQtTvhu8W/F.JbggC35MhF8aseJkIzP50xg4PwQ/H9S', '628126001002', 'penyewa', TRUE, TRUE, CURRENT_TIMESTAMP)
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (full_name, email, password_hash, phone_number, role, is_active, is_verified, verified_at)
VALUES ('Admin MaTa Futsal', 'mata.futsal@pengelola.id', '$2y$10$MGDDYrLegxNQtTvhu8W/F.JbggC35MhF8aseJkIzP50xg4PwQ/H9S', '6281362183901', 'pengelola', TRUE, TRUE, CURRENT_TIMESTAMP)
ON CONFLICT (email) DO NOTHING;

INSERT INTO users (full_name, email, password_hash, phone_number, role, is_active, is_verified, verified_at)
VALUES ('Admin Terminal Futsal', 'terminal.futsal@pengelola.id', '$2y$10$MGDDYrLegxNQtTvhu8W/F.JbggC35MhF8aseJkIzP50xg4PwQ/H9S', '6282167589661', 'pengelola', TRUE, TRUE, CURRENT_TIMESTAMP)
ON CONFLICT (email) DO NOTHING;

-- ---------------------------------------------------------------------
-- 2. SEED TABEL price_categories (3 KATEGORI HARGA PER JAM)
-- ---------------------------------------------------------------------
INSERT INTO price_categories (category_name, min_rate_idr, max_rate_idr, description) VALUES
('Ekonomis (< Rp100rb/jam)', 0, 99999, 'Lapangan ramah kantong untuk latihan rutin mahasiswa, pelajar, dan komunitas.')
ON CONFLICT (category_name) DO NOTHING;

INSERT INTO price_categories (category_name, min_rate_idr, max_rate_idr, description) VALUES
('Standar (Rp100rb - Rp150rb/jam)', 100000, 150000, 'Lapangan nyaman dengan rumput sintetis atau interlock terawat dan fasilitas lengkap.')
ON CONFLICT (category_name) DO NOTHING;

INSERT INTO price_categories (category_name, min_rate_idr, max_rate_idr, description) VALUES
('Premium (> Rp150rb/jam)', 150001, NULL, 'Lapangan standar turnamen dengan rumput FIFA quality atau vinyl, tribun, dan fasilitas lengkap.')
ON CONFLICT (category_name) DO NOTHING;

-- ---------------------------------------------------------------------
-- 3. SEED TABEL districts (21 KECAMATAN DI KOTA MEDAN)
-- ---------------------------------------------------------------------
INSERT INTO districts (district_code, district_name) VALUES
('KEC-01', 'Medan Baru'),
('KEC-02', 'Medan Polonia'),
('KEC-03', 'Medan Johor'),
('KEC-04', 'Medan Selayang'),
('KEC-05', 'Medan Sunggal'),
('KEC-06', 'Medan Helvetia'),
('KEC-07', 'Medan Petisah'),
('KEC-08', 'Medan Kota'),
('KEC-09', 'Medan Timur'),
('KEC-10', 'Medan Tembung'),
('KEC-11', 'Medan Area'),
('KEC-12', 'Medan Amplas'),
('KEC-13', 'Medan Marelan'),
('KEC-14', 'Medan Deli'),
('KEC-15', 'Medan Perjuangan'),
('KEC-16', 'Medan Denai'),
('KEC-17', 'Medan Barat'),
('KEC-18', 'Medan Maimun'),
('KEC-19', 'Medan Labuhan'),
('KEC-20', 'Medan Tuntungan'),
('KEC-21', 'Medan Belawan')
ON CONFLICT (district_code) DO NOTHING;

-- ---------------------------------------------------------------------
-- 4. SEED TABEL surface_types (4 JENIS LANTAI / RUMPUT)
-- ---------------------------------------------------------------------
INSERT INTO surface_types (surface_code, surface_name) VALUES
('LNT-01', 'Rumput Sintetis'),
('LNT-02', 'Vinyl / Taraflex'),
('LNT-03', 'Interlock'),
('LNT-04', 'Semen / Beton Halus')
ON CONFLICT (surface_code) DO NOTHING;

-- ---------------------------------------------------------------------
-- 5. SEED TABEL facilities (8 FASILITAS)
-- ---------------------------------------------------------------------
INSERT INTO facilities (facility_name) VALUES
('Parkir Luas'),
('Musholla'),
('Kantin & Minuman'),
('Kamar Mandi / Shower'),
('Tribun Penonton'),
('Wi-Fi Gratis'),
('Sewa Rompi & Bola'),
('Kipas Industri / AC')
ON CONFLICT (facility_name) DO NOTHING;

-- ---------------------------------------------------------------------
-- 6. SEED TABEL courts (61 LAPANGAN FUTSAL REAL TERVERIFIKASI GOOGLE MAPS DI KOTA MEDAN)
-- ---------------------------------------------------------------------
INSERT INTO courts (
    court_code, user_id, court_name, venue_name, gmaps_rating, gmaps_review_count,
    address, latitude, longitude, phone_number, hourly_rate_idr,
    open_time, close_time, availability_status, price_category_id, district_id, surface_id
)
SELECT
    v.court_code,
    u.user_id,
    v.court_name,
    v.venue_name,
    v.gmaps_rating,
    v.gmaps_review_count,
    v.address,
    v.latitude,
    v.longitude,
    v.phone_number,
    v.hourly_rate_idr,
    v.open_time::time,
    v.close_time::time,
    v.availability_status,
    pc.category_id,
    d.district_id,
    st.surface_id
FROM (VALUES
    ('FUT-001', 'mata.futsal@pengelola.id', 'Lapangan 1 (Interlock Siang)', 'MaTa Futsal', 4.3, 28, 'Gg. Eka Handayani No.5, Jl. Eka Surya, Gedung Johor, Kec. Medan Johor, Kota Medan', 3.515518, 98.662144, NULL, 100000, '08:00', '22:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-03', 'LNT-03'),
    ('FUT-002', 'mata.futsal@pengelola.id', 'Lapangan 2 (Interlock Malam)', 'MaTa Futsal', 4.3, 28, 'Gg. Eka Handayani No.5, Jl. Eka Surya, Gedung Johor, Kec. Medan Johor, Kota Medan', 3.515550, 98.662180, NULL, 120000, '08:00', '22:00', 'Booked', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-03', 'LNT-03'),
    ('FUT-003', NULL, 'Lapangan Sintetis Utama', 'Point Futsal', 4.2, 520, 'Jl. Bunga Cempaka No.28, Padang Bulan Selayang II, Kec. Medan Selayang, Kota Medan', 3.551474, 98.649144, '6283124694646', 110000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-004', 'terminal.futsal@pengelola.id', 'Lapangan Sintetis A', 'Terminal Futsal', 4.2, 847, 'Jl. SMTK Medan No.10, Padang Bulan Selayang I, Kec. Medan Selayang, Kota Medan', 3.564807, 98.647141, '6282167589661', 130000, '07:00', '22:00', 'Sedang Dipakai', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-005', NULL, 'Lapangan Sintetis USU', 'Village Futsal', 4.6, 1212, 'Gg. Susuk VIII No.3, Padang Bulan Selayang I, Kec. Medan Selayang, Kota Medan, Sumatera Utara 20131', 3.561570, 98.649124, '62618200220', 95000, '07:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-006', NULL, 'Lapangan Rumput Limonta FIFA', 'DELIMA FUTSAL', 4.2, 133, 'Jl. Ternak No.103/235, Polonia, Kec. Medan Polonia, Kota Medan, Sumatera Utara 20157', 3.562105, 98.666840, NULL, 165000, '07:00', '22:00', 'Booked', 'Premium (> Rp150rb/jam)', 'KEC-02', 'LNT-01'),
    ('FUT-007', NULL, 'Lapangan Sintetis Utama', 'MEGA Futsal', 4.2, 656, 'JMGJ+97X, Jl. Gunung Krakatau, Pulo Brayan Darat II, Kec. Medan Timur, Kota Medan', 3.625980, 98.680720, '62616611572', 140000, '08:00', '23:59', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-09', 'LNT-01'),
    ('FUT-008', NULL, 'Lapangan Semen Indoor', 'Pelita Putsal', 4.0, 128, 'JM3P+MX5, Jl. Pelita I, Sidorame Bar. I, Kec. Medan Perjuangan, Kota Medan, Sumatera Utara 20233', 3.604134, 98.687477, '6281375593132', 110000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-15', 'LNT-04'),
    ('FUT-009', NULL, 'Lapangan Sintetis Tuasan', 'Ido Futsal', 4.2, 169, 'Jl. Tuasan No.6, Sidorejo Hilir, Kec. Medan Tembung, Kota Medan', 3.616096, 98.695402, '6285373340996', 90000, '09:00', '23:45', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-10', 'LNT-01'),
    ('FUT-010', NULL, 'Lapangan Sintetis Garuda', 'M2M Futsal', 4.2, 492, 'Jl. Garuda No.6, Sei Sikambing B, Kec. Medan Sunggal, Kota Medan, Sumatera Utara 20122', 3.587731, 98.641392, '6282166238234', 95000, '08:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-05', 'LNT-01'),
    ('FUT-011', NULL, 'Lapangan Sintetis Premium', 'Achilles Sport Arena', 4.2, 75, 'Jl. Sunggal No.267, Tanjung Rejo, Kec. Medan Sunggal, Kota Medan', 3.578326, 98.627831, '628116096200', 180000, '08:00', '23:59', 'Tersedia', 'Premium (> Rp150rb/jam)', 'KEC-05', 'LNT-01'),
    ('FUT-012', NULL, 'Lapangan Interlock Helvetia', '33 futsal', 4.2, 113, 'Jl. Setia Budi No.33, Helvetia Timur, Kec. Medan Helvetia, Kota Medan', 3.615259, 98.654301, '626178365428', 90000, '08:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-06', 'LNT-03'),
    ('FUT-013', NULL, 'Lapangan Mini Soccer & Futsal', 'Mini Soccer GM Sport Center', 4.6, 14, 'Jl. Gajah Mada No.48, Sei Sikambing D, Kec. Medan Petisah, Kota Medan', 3.584488, 98.660202, '6283890006367', 170000, '08:00', '23:00', 'Tersedia', 'Premium (> Rp150rb/jam)', 'KEC-07', 'LNT-01'),
    ('FUT-014', NULL, 'Lapangan Sintetis Sei Belutu', 'Total Futsal 2', 4.3, 644, 'Jalan Sei Belutu No.101, Padang Bulan Selayang I, Kec. Medan Selayang, Kota Medan', 3.575722, 98.645645, '6281375298282', 130000, '08:00', '22:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-015', NULL, 'Lapangan Sintetis Menteng', 'Ari Futsal', 4.5, 203, 'Jl. Menteng VII Gg. Wakaf No.10, Medan Tenggara, Kec. Medan Denai, Kota Medan', 3.555077, 98.715813, '628116002360', 95000, '08:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-16', 'LNT-01'),
    ('FUT-016', NULL, 'Lapangan Mini Soccer Johor', 'JOHOR MINISOCCER', 4.6, 46, 'GMF9+R6X, Jl. Eka Rasmi, Gedung Johor, Kec. Medan Johor, Kota Medan', 3.524614, 98.668097, '6282382378046', 175000, '07:00', '23:59', 'Tersedia', 'Premium (> Rp150rb/jam)', 'KEC-03', 'LNT-01'),
    ('FUT-017', NULL, 'Lapangan Sintetis Marelan', 'ARWANA FUTSAL & GOR BADMINTON', 4.2, 114, 'Jl. Marelan V No.18, Rengas Pulau, Kec. Medan Marelan, Kota Medan, Sumatera Utara 20255', 3.697994, 98.655933, '6282166124305', 90000, '00:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-13', 'LNT-01'),
    ('FUT-018', NULL, 'Lapangan Sintetis Utama', 'de Futsal', 4.4, 240, 'Jl. Suka Aman No.1A, Sitirejo II, Kec. Medan Amplas, Kota Medan', 3.547823, 98.691323, '6281362866587', 125000, '08:00', '23:30', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-12', 'LNT-01'),
    ('FUT-019', NULL, 'Lapangan Sintetis Air Bersih', 'Galaxy Futsal', 4.3, 319, 'Jl. Air Bersih Ujung No.155, Sudirejo I, Kec. Medan Kota, Kota Medan, Sumatera Utara 20226', 3.559543, 98.706182, '628116067567', 120000, '08:00', '23:59', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-08', 'LNT-01'),
    ('FUT-020', NULL, 'Lapangan Futsal Cemara', 'ONE-A Badminton & Futsal', 4.3, 362, 'Jl. Cemara No.1 A, Pulo Brayan Darat II, Kec. Medan Timur, Kota Medan', 3.630122, 98.682655, '628116368112', 140000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-09', 'LNT-03'),
    ('FUT-021', NULL, 'Lapangan Sintetis Sipirok', 'Bali Futsal', 4.4, 118, 'Jl. Sipirok No.118, Padang Bulan Selayang I, Kec. Medan Selayang, Kota Medan', 3.570766, 98.652331, '6282161111394', 110000, '08:00', '23:59', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-022', NULL, 'Lapangan Sintetis Seksama', 'JR Futsal', 4.3, 302, 'Jl. Seksama No.89 C, Sitirejo III, Kec. Medan Amplas, Kota Medan', 3.552209, 98.711052, '6281373181581', 95000, '08:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-12', 'LNT-01'),
    ('FUT-023', NULL, 'Lapangan Sintetis Harmonika', 'KEJORA FUTSAL & Foodcourt', 4.5, 93, 'Jl. Harmonika Baru, Padang Bulan Selayang II, Kec. Medan Selayang, Kota Medan', 3.555007, 98.643362, '6282174749498', 115000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-024', NULL, 'Lapangan Sintetis Jermal', 'Star Futsal 88', 4.3, 91, 'Jl. Jermal XII No.70, Denai, Kec. Medan Denai, Kota Medan', 3.572506, 98.730289, NULL, 90000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-16', 'LNT-01'),
    ('FUT-025', NULL, 'Lapangan Sintetis Rawe', 'Surya Futsal', 4.2, 77, 'Jl. Rawe 7, Tangkahan, Kec. Medan Labuhan, Kota Medan', 3.688467, 98.696742, '62895360844491', 85000, '08:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-19', 'LNT-01'),
    ('FUT-026', NULL, 'Lapangan Sintetis Rahayu', 'JM Futsal', 4.3, 202, 'Gg. Rahayu No.53E, Binjai, Kec. Medan Denai, Kota Medan', 3.568361, 98.714800, '62617332886', 90000, '08:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-16', 'LNT-01'),
    ('FUT-027', NULL, 'Lapangan Sintetis Laksana', 'Futsal Tibor', 4.1, 239, 'Jl. Laksana No.4, Sei Sikambing B, Kec. Medan Sunggal, Kota Medan', 3.581755, 98.642530, '6282235823933', 100000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-05', 'LNT-01'),
    ('FUT-028', NULL, 'Lapangan Mini Soccer Utama', 'Medan Mini Soccer', 4.6, 232, 'GJRR+8FQ, Padang Bulan Selayang II, Kec. Medan Selayang, Kota Medan', 3.540861, 98.641194, '628195118883', 185000, '08:00', '23:59', 'Tersedia', 'Premium (> Rp150rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-029', NULL, 'Lapangan Sintetis Karya Setuju', 'Karya futsal Dan Cafe', 4.6, 64, 'Jl. Karya Setuju, Karang Berombak, Kec. Medan Barat, Kota Medan', 3.610619, 98.667681, NULL, 115000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-17', 'LNT-01'),
    ('FUT-030', NULL, 'Lapangan Sintetis Marbun', 'D''KICKERS FUTSAL MARBUN', 4.1, 190, 'HP92+FH6, Teladan Timur, Kec. Medan Kota, Kota Medan', 3.568657, 98.701406, '6282160090907', 100000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-08', 'LNT-01'),
    ('FUT-031', NULL, 'Lapangan Sintetis Tuntungan', 'Rajawali Futsal 3', 3.6, 189, 'Jl. Jamin Ginting KM 14, Kel. Sidomulyo, Kec. Medan Tuntungan, Kota Medan', 3.499128, 98.610874, '62618360239', 85000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-20', 'LNT-01'),
    ('FUT-032', NULL, 'Lapangan Sintetis Kemuning', 'GAMA LAP FUTSAL & CAFE', 4.6, 173, 'Jl. Kemuning No.8, Perintis, Kec. Medan Timur, Kota Medan', 3.597818, 98.682737, '6281323238259', 135000, '09:00', '22:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-09', 'LNT-01'),
    ('FUT-033', NULL, 'Lapangan Mini Soccer Pembangunan', 'GAMA Mini Soccer', 4.3, 141, 'Jl. Pembangunan No.82, Helvetia Timur, Kec. Medan Helvetia, Kota Medan', 3.609676, 98.651885, NULL, 175000, '08:00', '23:59', 'Tersedia', 'Premium (> Rp150rb/jam)', 'KEC-06', 'LNT-01'),
    ('FUT-034', NULL, 'Lapangan Sintetis Saudara', 'Saudara Futsal', 4.1, 134, 'Jl. Saudara No.72, Sudirejo II, Kec. Medan Kota, Kota Medan', 3.556959, 98.702210, '6281361517919', 95000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-08', 'LNT-01'),
    ('FUT-035', NULL, 'Lapangan Soccer & Futsal', 'AW Soccer Park', 4.3, 121, 'Jl. Setia Budi Ps. II, Tanjung Sari, Kec. Medan Selayang, Kota Medan', 3.554847, 98.630937, '6282134997287', 170000, '08:00', '23:59', 'Tersedia', 'Premium (> Rp150rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-036', NULL, 'Lapangan Sintetis Tuntungan', 'Mozank Futsal Centre', 4.2, 118, 'Simpang Selayang, Kec. Medan Tuntungan, Kota Medan', 3.523882, 98.622313, '6283182221093', 95000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-20', 'LNT-01'),
    ('FUT-037', NULL, 'Lapangan Futsal Ps. I', 'Antik Futsal', 4.2, 114, 'HJX9+8RC, Jl. Ps. I, Tanjung Gusta, Kec. Medan Helvetia, Kota Medan', 3.598318, 98.619507, '6281263666228', 90000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-06', 'LNT-01'),
    ('FUT-038', NULL, 'Lapangan Futsal Pukat Banting', 'Mustika Sports Center', 4.6, 102, 'Jl. Pukat Banting II No.48, Bantan, Kec. Medan Tembung, Kota Medan', 3.591651, 98.717160, '62617366148', 135000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-10', 'LNT-03'),
    ('FUT-039', NULL, 'Lapangan Sintetis Johor', 'Erje Futsal', 4.0, 102, 'Gg. Setia No.9, Gedung Johor, Kec. Medan Johor, Kota Medan', 3.521640, 98.665795, NULL, 90000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-03', 'LNT-01'),
    ('FUT-040', NULL, 'Lapangan Sintetis Gaperta', 'Gaperta Futsal', 4.3, 99, 'Jl. Gaperta Ujung No.78, Tanjung Gusta, Kec. Medan Helvetia, Kota Medan', 3.605537, 98.618061, '6281361212460', 105000, '08:00', '23:59', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-06', 'LNT-01'),
    ('FUT-041', NULL, 'Lapangan Mini Soccer & Futsal', 'The Green Center', 4.7, 97, 'Jl. Gaperta X, Helvetia Tengah, Kec. Medan Helvetia, Kota Medan', 3.607329, 98.636625, '6285277771688', 175000, '08:00', '23:59', 'Tersedia', 'Premium (> Rp150rb/jam)', 'KEC-06', 'LNT-01'),
    ('FUT-042', NULL, 'Lapangan Sintetis Pembangunan', 'Family futsal', 4.0, 96, 'Jl. Pembangunan No.122, Padang Bulan, Kec. Medan Baru, Kota Medan', 3.559473, 98.651752, '628126091563', 95000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-01', 'LNT-01'),
    ('FUT-043', NULL, 'Lapangan Futsal Perwira', 'GOR PERWIRA 2 / JOYFUL SPORT CLUB', 4.3, 88, 'Jl. Perwira II No.214, Pulo Brayan Bengkel, Kec. Medan Timur, Kota Medan', 3.636972, 98.685527, '6281372220762', 120000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-09', 'LNT-03'),
    ('FUT-044', NULL, 'Lapangan Sintetis Namira', 'Futsal rambutan Namira', 4.4, 84, 'Gg. Rambutan I No.9, Tanjung Sari, Kec. Medan Selayang, Kota Medan', 3.556942, 98.632197, '6282123966144', 100000, '08:00', '23:59', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-04', 'LNT-01'),
    ('FUT-045', NULL, 'Lapangan Sintetis Polonia', 'Polonia futsal', 4.4, 78, 'Jl. Polonia No.531, Polonia, Kec. Medan Polonia, Kota Medan', 3.558789, 98.668999, '628978034897', 110000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-02', 'LNT-01'),
    ('FUT-046', NULL, 'Lapangan Sintetis Puri', 'STAR FUTSAL', 4.1, 77, 'Jl. Puri No.403B, Kota Matsum II, Kec. Medan Area, Kota Medan', 3.577993, 98.698230, '6282370522181', 100000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-11', 'LNT-01'),
    ('FUT-047', NULL, 'Lapangan Sintetis Balam', 'BALAM FUTSAL', 4.3, 71, 'Jl. Balam, Sei Sikambing B, Kec. Medan Sunggal, Kota Medan', 3.582833, 98.630632, NULL, 100000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-05', 'LNT-01'),
    ('FUT-048', NULL, 'Lapangan Sintetis Brayan', 'Stadium Futsal Brayan', 4.5, 68, 'JMP8+7XF, Jl. KL. Yos Sudarso, Pulo Brayan Kota, Kec. Medan Barat, Kota Medan', 3.635688, 98.667422, NULL, 110000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-17', 'LNT-01'),
    ('FUT-049', NULL, 'Lapangan Sintetis Karya Kasih', 'Lapangan Futsal Electric Ball Karya Kasih', 4.2, 48, 'Jl. Karya Kasih No.189, Pangkalan Masyhur, Kec. Medan Johor, Kota Medan', 3.533550, 98.671430, '62617850651', 105000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-03', 'LNT-01'),
    ('FUT-050', NULL, 'Lapangan Sintetis Letda Sujono', '3H Futsal', 3.4, 46, 'HPWP+VJH, Gg. Kapuk Jl. Letda Sujono, Bandar Selamat, Kec. Medan Tembung, Kota Medan', 3.597181, 98.736620, '6282370346044', 85000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-10', 'LNT-01'),
    ('FUT-051', NULL, 'Lapangan Sintetis Sidodame', 'MMC FUTSAL', 4.4, 43, 'Jl. Sidodame No.264B, Pulo Brayan Darat II, Kec. Medan Timur, Kota Medan', 3.623849, 98.689881, NULL, 105000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-09', 'LNT-01'),
    ('FUT-052', NULL, 'Lapangan Futsal Garu 1', 'Citra Senior', 3.8, 41, 'Jl. Garu 1 No.87, Harjosari I, Kec. Medan Amplas, Kota Medan', 3.547772, 98.705435, '62617875024', 90000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-12', 'LNT-01'),
    ('FUT-053', NULL, 'Lapangan Sintetis Amplas', 'TYO FUTSAL', 4.0, 40, 'GPV7+PV2, Timbang Deli, Kec. Medan Amplas, Kota Medan', 3.544259, 98.714643, NULL, 85000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-12', 'LNT-01'),
    ('FUT-054', NULL, 'Lapangan Futsal Kebangsaan', 'Kebangsaan sports center', 4.7, 37, 'Komplek Sekolah Kebangsaan, Jl. Menteng Raya No.175A, Binjai, Kec. Medan Denai, Kota Medan', 3.568124, 98.719415, '6282275183860', 135000, '08:00', '23:30', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-16', 'LNT-03'),
    ('FUT-055', NULL, 'Lapangan Sintetis Marelan', 'Bakri Futsal & Badminton', 4.2, 36, 'MMP6+XQ3, Rengas Pulau, Kec. Medan Marelan, Kota Medan', 3.687385, 98.661934, '6282168007087', 90000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-13', 'LNT-01'),
    ('FUT-056', NULL, 'Lapangan Sintetis Amplas', 'Flash Futsal', 3.8, 29, 'GPV5+5R3, Harjosari II, Kec. Medan Amplas, Kota Medan', 3.542883, 98.709533, NULL, 85000, '08:00', '22:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-12', 'LNT-01'),
    ('FUT-057', NULL, 'Lapangan Mini Soccer Rejeki', 'Stadium Mini Soccer FC Batak United', 4.6, 28, 'Jl. Rejeki No.10, Sei Sikambing C II, Kec. Medan Helvetia, Kota Medan', 3.587609, 98.646940, '6287795163204', 175000, '08:00', '23:00', 'Tersedia', 'Premium (> Rp150rb/jam)', 'KEC-06', 'LNT-01'),
    ('FUT-058', NULL, 'Lapangan Sintetis Seto', 'Star 69 Futsal', 4.1, 22, 'Jl. Seto No.69, Tegal Sari II, Kec. Medan Area, Kota Medan', 3.573492, 98.708081, '6282247913634', 95000, '08:00', '22:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-11', 'LNT-01'),
    ('FUT-059', NULL, 'Lapangan Sintetis Platina', 'FUTSAL KAKEK', 4.5, 12, 'Jl. Platina VII C No.10, Titi Papan, Kec. Medan Deli, Kota Medan', 3.687076, 98.659139, '6283180883060', 85000, '00:00', '23:59', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-14', 'LNT-01'),
    ('FUT-060', NULL, 'Lapangan Sintetis Rawa Cangkuk', 'Simple Futsal', 5.0, 11, 'HPH8+VGG, Jl. Rw. Cangkuk I, Tegal Sari Mandala III, Kec. Medan Denai, Kota Medan', 3.579717, 98.716308, '6281298981142', 110000, '08:00', '23:00', 'Tersedia', 'Standar (Rp100rb - Rp150rb/jam)', 'KEC-16', 'LNT-01'),
    ('FUT-061', NULL, 'Lapangan Sintetis Pulo Brayan', 'Gembira Futsal', 3.8, 11, 'JMVJ+5PR, Mabar, Kec. Medan Deli, Kota Medan', 3.642991, 98.681756, '6282363601765', 85000, '08:00', '23:00', 'Tersedia', 'Ekonomis (< Rp100rb/jam)', 'KEC-14', 'LNT-01')
) AS v(
    court_code, owner_email, court_name, venue_name, gmaps_rating, gmaps_review_count,
    address, latitude, longitude, phone_number, hourly_rate_idr,
    open_time, close_time, availability_status, category_name, district_code, surface_code
)
LEFT JOIN users u ON u.email = v.owner_email
JOIN price_categories pc ON pc.category_name = v.category_name
JOIN districts d ON d.district_code = v.district_code
JOIN surface_types st ON st.surface_code = v.surface_code
ON CONFLICT (court_code) DO NOTHING;

-- ---------------------------------------------------------------------
-- 7. SEED TABEL court_facilities (FASILITAS PER LAPANGAN)
-- ---------------------------------------------------------------------
INSERT INTO court_facilities (court_id, facility_id)
SELECT c.court_id, f.facility_id
FROM courts c
JOIN facilities f ON (
    f.facility_name IN ('Parkir Luas', 'Kantin & Minuman', 'Sewa Rompi & Bola')
    OR (c.hourly_rate_idr >= 110000 AND f.facility_name IN ('Musholla', 'Kamar Mandi / Shower'))
    OR (c.hourly_rate_idr >= 160000 AND f.facility_name IN ('Tribun Penonton', 'Wi-Fi Gratis', 'Kipas Industri / AC'))
)
ON CONFLICT DO NOTHING;

-- ---------------------------------------------------------------------
-- 8. SEED BOOKINGS & REVIEWS DEMO (IDEMPOTEN)
-- ---------------------------------------------------------------------
INSERT INTO bookings (
    booking_code, customer_id, court_id, booking_date, start_time, end_time,
    hourly_rate_idr, team_name, player_count, notes, status
)
SELECT
    'FUTB-2026-0001',
    (SELECT user_id FROM users WHERE email = 'andi@penyewa.id' LIMIT 1),
    (SELECT court_id FROM courts WHERE court_code = 'FUT-001' LIMIT 1),
    CURRENT_DATE - INTERVAL '3 days',
    '19:00:00'::time,
    '21:00:00'::time,
    100000,
    'Medan FC',
    12,
    'Sparring rutin malam minggu di MaTa Futsal.',
    'completed'
WHERE NOT EXISTS (SELECT 1 FROM bookings WHERE booking_code = 'FUTB-2026-0001');

INSERT INTO bookings (
    booking_code, customer_id, court_id, booking_date, start_time, end_time,
    hourly_rate_idr, team_name, player_count, notes, status
)
SELECT
    'FUTB-2026-0002',
    (SELECT user_id FROM users WHERE email = 'rizky@penyewa.id' LIMIT 1),
    (SELECT court_id FROM courts WHERE court_code = 'FUT-002' LIMIT 1),
    CURRENT_DATE,
    '19:00:00'::time,
    '21:00:00'::time,
    120000,
    'Johor United',
    14,
    'Booking rutin jam malam MaTa Futsal.',
    'confirmed'
WHERE NOT EXISTS (SELECT 1 FROM bookings WHERE booking_code = 'FUTB-2026-0002');

INSERT INTO bookings (
    booking_code, customer_id, court_id, booking_date, start_time, end_time,
    hourly_rate_idr, team_name, player_count, notes, status
)
SELECT
    'FUTB-2026-0003',
    (SELECT user_id FROM users WHERE email = 'andi@penyewa.id' LIMIT 1),
    (SELECT court_id FROM courts WHERE court_code = 'FUT-004' LIMIT 1),
    CURRENT_DATE,
    '18:00:00'::time,
    '20:00:00'::time,
    130000,
    'Selayang Putra FC',
    10,
    'Sedang main jam sore-malam di Terminal Futsal.',
    'ongoing'
WHERE NOT EXISTS (SELECT 1 FROM bookings WHERE booking_code = 'FUTB-2026-0003');

INSERT INTO bookings (
    booking_code, customer_id, court_id, booking_date, start_time, end_time,
    hourly_rate_idr, team_name, player_count, notes, status
)
SELECT
    'FUTB-2026-0004',
    (SELECT user_id FROM users WHERE email = 'rizky@penyewa.id' LIMIT 1),
    (SELECT court_id FROM courts WHERE court_code = 'FUT-006' LIMIT 1),
    CURRENT_DATE + INTERVAL '1 day',
    '20:00:00'::time,
    '22:00:00'::time,
    165000,
    'Polonia All-Star',
    12,
    'Mohon disiapkan rompi warna merah & biru.',
    'pending'
WHERE NOT EXISTS (SELECT 1 FROM bookings WHERE booking_code = 'FUTB-2026-0004');

INSERT INTO reviews (booking_id, rating, review_text)
SELECT
    b.booking_id,
    5,
    'Lantai interlock mulus, musholla & kantin bersih, dan parkir luas. Sangat recommended buat main di Medan Johor!'
FROM bookings b
WHERE b.booking_code = 'FUTB-2026-0001'
ON CONFLICT (booking_id) DO NOTHING;

INSERT INTO booking_contacts (
    booking_id, customer_id, court_id, contact_phone, contact_email,
    preferred_channel, sender_role, inquiry_message, confirmation_status
)
SELECT
    b.booking_id,
    b.customer_id,
    b.court_id,
    '628126001002',
    'rizky@penyewa.id',
    'whatsapp',
    'penyewa',
    'Halo admin MaTa Futsal, apakah kami bisa datang 15 menit lebih awal untuk pemanasan?',
    'confirmed'
FROM bookings b
WHERE b.booking_code = 'FUTB-2026-0002'
AND NOT EXISTS (SELECT 1 FROM booking_contacts WHERE booking_id = b.booking_id);

COMMIT;
