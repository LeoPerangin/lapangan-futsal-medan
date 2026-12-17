<?php

namespace App\Models;

use App\Libraries\PhoneNormalizer;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;

class CourtModel extends Model
{
    protected $table            = 'courts';
    protected $primaryKey       = 'court_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'court_code',
        'user_id',
        'court_name',
        'venue_name',
        'gmaps_rating',
        'gmaps_review_count',
        'address',
        'latitude',
        'longitude',
        'phone_number',
        'hourly_rate_idr',
        'open_time',
        'close_time',
        'availability_status',
        'price_category_id',
        'district_id',
        'surface_id',
        'version',
    ];

    protected $useTimestamps = false;

    /**
     * Retrieve paginated futsal courts from vw_courts_detail with filtering & sorting
     */
    public function getFilteredCourts(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = min(500, max(1, $perPage));
        $offset = ($page - 1) * $perPage;

        $builder = $this->db->table('vw_courts_detail');

        if (! empty($filters['status']) && $filters['status'] !== 'ALL') {
            $builder->where('availability_status', trim((string) $filters['status']));
        }

        if (! empty($filters['price_category_id']) && $filters['price_category_id'] !== 'ALL') {
            $builder->where('price_category_id', (int) $filters['price_category_id']);
        }

        if (! empty($filters['district_id']) && $filters['district_id'] !== 'ALL') {
            $builder->where('district_id', (int) $filters['district_id']);
        }

        if (! empty($filters['surface_id']) && $filters['surface_id'] !== 'ALL') {
            $builder->where('surface_id', (int) $filters['surface_id']);
        }

        if (! empty($filters['facility_id']) && $filters['facility_id'] !== 'ALL') {
            $facId = (int) $filters['facility_id'];
            $builder->where($this->db->escape($facId) . ' = ANY(facility_ids)', null, false);
        }

        if (! empty($filters['min_rate'])) {
            $builder->where('hourly_rate_idr >=', (int) $filters['min_rate']);
        }
        if (! empty($filters['max_rate'])) {
            $builder->where('hourly_rate_idr <=', (int) $filters['max_rate']);
        }

        if (! empty($filters['min_rating'])) {
            $builder->where('gmaps_rating >=', (float) $filters['min_rating']);
        }

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('court_code', $q, 'both', null, true)
                ->orLike('court_name', $q, 'both', null, true)
                ->orLike('venue_name', $q, 'both', null, true)
                ->orLike('address', $q, 'both', null, true)
                ->orLike('price_category_name', $q, 'both', null, true)
                ->orLike('district_name', $q, 'both', null, true)
                ->orLike('surface_name', $q, 'both', null, true)
                ->orLike('facilities_text', $q, 'both', null, true)
                ->groupEnd();
        }

        $sort = $filters['sort'] ?? 'id_asc';
        switch ($sort) {
            case 'rating_desc':
                $builder->orderBy('gmaps_rating', 'DESC')->orderBy('gmaps_review_count', 'DESC');
                break;
            case 'reviews_desc':
                $builder->orderBy('gmaps_review_count', 'DESC');
                break;
            case 'rate_asc':
            case 'price_asc':
                $builder->orderBy('hourly_rate_idr', 'ASC');
                break;
            case 'rate_desc':
            case 'price_desc':
                $builder->orderBy('hourly_rate_idr', 'DESC');
                break;
            case 'name_asc':
                $builder->orderBy('venue_name', 'ASC')->orderBy('court_name', 'ASC');
                break;
            default:
                $builder->orderBy('court_id', 'ASC');
                break;
        }

        if ($page === 1 && $perPage >= 150) {
            $rows = $builder->limit($perPage, $offset)->get()->getResultArray();
            $total = count($rows) < $perPage
                ? count($rows)
                : (clone $builder)->countAllResults(false);
        } else {
            $totalBuilder = clone $builder;
            $total = $totalBuilder->countAllResults(false);
            $rows = $builder->limit($perPage, $offset)->get()->getResultArray();
        }

        $items = array_map(fn (array $r): array => $this->formatCourtRow($r), $rows);

        return [
            'items' => $items,
            'meta'  => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total_items'  => $total,
                'total_pages'  => (int) ceil($total / $perPage),
            ],
        ];
    }

    /**
     * Get detail of a single court by court_id or court_code
     */
    public function getCourtDetail(int|string $identifier): ?array
    {
        $builder = $this->db->table('vw_courts_detail');
        if (is_numeric($identifier)) {
            $builder->where('court_id', (int) $identifier);
        } else {
            $builder->where('court_code', strtoupper(trim((string) $identifier)));
        }

        $row = $builder->get()->getRowArray();
        if (! $row) {
            return null;
        }

        $formatted = $this->formatCourtRow($row);

        $reviews = $this->db->table('reviews r')
            ->select('r.review_id, r.rating, r.review_text, r.created_at, u.full_name as reviewer_name')
            ->join('bookings b', 'b.booking_id = r.booking_id', 'inner')
            ->join('users u', 'u.user_id = b.customer_id', 'inner')
            ->where('b.court_id', $formatted['court_id'])
            ->orderBy('r.review_id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $formatted['recent_reviews'] = $reviews;

        return $formatted;
    }

    /**
     * Create court in ACID transaction
     */
    public function createCourt(array $data, array $facilityIds): array
    {
        $rawPhone = trim((string) ($data['phone_number'] ?? ''));
        $phone = $rawPhone !== '' ? PhoneNormalizer::normalize($rawPhone) : null;

        $courtCode = strtoupper(trim((string) ($data['court_code'] ?? '')));
        if ($courtCode === '') {
            $nextRow = $this->db->query("SELECT 'FUT-' || LPAD((COALESCE(MAX(SUBSTRING(court_code FROM 5)::INT), 0) + 1)::TEXT, 3, '0') AS next_code FROM courts")->getRowArray();
            $courtCode = $nextRow['next_code'] ?? 'FUT-999';
        }

        $sql = "INSERT INTO courts (
            court_code, user_id, court_name, venue_name, gmaps_rating, gmaps_review_count,
            address, latitude, longitude, phone_number, hourly_rate_idr,
            open_time, close_time, availability_status, price_category_id, district_id, surface_id, version
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1) RETURNING court_id";

        $res = $this->db->query($sql, [
            $courtCode,
            ! empty($data['user_id']) ? (int) $data['user_id'] : null,
            trim((string) ($data['court_name'] ?? '')),
            trim((string) ($data['venue_name'] ?? 'GOR Futsal Medan')),
            (float) ($data['gmaps_rating'] ?? 4.7),
            (int) ($data['gmaps_review_count'] ?? 0),
            trim((string) ($data['address'] ?? 'Medan, Sumatera Utara')),
            (float) ($data['latitude'] ?? 3.5952),
            (float) ($data['longitude'] ?? 98.6722),
            $phone,
            (int) ($data['hourly_rate_idr'] ?? 120000),
            trim((string) ($data['open_time'] ?? '08:00')),
            trim((string) ($data['close_time'] ?? '23:00')),
            trim((string) ($data['availability_status'] ?? 'Tersedia')),
            (int) ($data['price_category_id'] ?? 1),
            (int) ($data['district_id'] ?? 1),
            (int) ($data['surface_id'] ?? 1),
        ]);

        $row = $res->getRowArray();
        $courtId = (int) ($row['court_id'] ?? 0);

        if (! empty($facilityIds)) {
            $facInserts = [];
            foreach (array_unique($facilityIds) as $fid) {
                if ((int) $fid > 0) {
                    $facInserts[] = [
                        'court_id'    => $courtId,
                        'facility_id' => (int) $fid,
                    ];
                }
            }
            if (! empty($facInserts)) {
                $this->db->table('court_facilities')->insertBatch($facInserts);
            }
        }

        return $this->getCourtDetail($courtId);
    }

    /**
     * Update court with Optimistic Locking
     */
    public function updateCourt(int $courtId, array $data, ?array $facilityIds, int $expectedVersion): array
    {
        $hasPhone = array_key_exists('phone_number', $data);
        $rawPhone = $hasPhone ? trim((string) ($data['phone_number'] ?? '')) : '';
        $phone = ($hasPhone && $rawPhone !== '') ? PhoneNormalizer::normalize($rawPhone) : null;

        $updateCols = [];
        $binds = [];

        $allowedMap = [
            'court_name'          => 'string',
            'venue_name'          => 'string',
            'address'             => 'string',
            'gmaps_rating'        => 'float',
            'gmaps_review_count'  => 'int',
            'hourly_rate_idr'     => 'int',
            'open_time'           => 'string',
            'close_time'          => 'string',
            'availability_status' => 'string',
            'price_category_id'   => 'int',
            'district_id'         => 'int',
            'surface_id'          => 'int',
            'latitude'            => 'float',
            'longitude'           => 'float',
        ];

        foreach ($allowedMap as $field => $type) {
            if (array_key_exists($field, $data)) {
                $updateCols[] = "{$field} = ?";
                if ($type === 'int') {
                    $binds[] = (int) $data[$field];
                } elseif ($type === 'float') {
                    $binds[] = (float) $data[$field];
                } else {
                    $binds[] = trim((string) $data[$field]);
                }
            }
        }

        if ($hasPhone) {
            $updateCols[] = 'phone_number = ?';
            $binds[] = $phone;
        }

        $updateCols[] = 'version = version + 1';

        $binds[] = $courtId;
        $binds[] = $expectedVersion;

        $sql = 'UPDATE courts SET ' . implode(', ', $updateCols) . ' WHERE court_id = ? AND version = ? RETURNING court_id';
        $res = $this->db->query($sql, $binds);

        if ($res->getNumRows() === 0) {
            $exists = $this->db->table('courts')->where('court_id', $courtId)->countAllResults();
            if ($exists === 0) {
                throw new DatabaseException("Lapangan futsal dengan ID {$courtId} tidak ditemukan.", 404);
            }
            throw new DatabaseException('OPTIMISTIC_LOCK_CONFLICT: Data lapangan telah diubah oleh pengguna lain. Muat ulang dan coba lagi.', 409);
        }

        if ($facilityIds !== null) {
            $this->db->table('court_facilities')->where('court_id', $courtId)->delete();
            $facInserts = [];
            foreach (array_unique($facilityIds) as $fid) {
                if ((int) $fid > 0) {
                    $facInserts[] = [
                        'court_id'    => $courtId,
                        'facility_id' => (int) $fid,
                    ];
                }
            }
            if (! empty($facInserts)) {
                $this->db->table('court_facilities')->insertBatch($facInserts);
            }
        }

        return $this->getCourtDetail($courtId);
    }

    /**
     * Delete court
     */
    public function deleteCourt(int $courtId): bool
    {
        $exists = $this->db->table('courts')->where('court_id', $courtId)->countAllResults();
        if ($exists === 0) {
            throw new DatabaseException("Lapangan futsal dengan ID {$courtId} tidak ditemukan.", 404);
        }

        $this->db->table('courts')->where('court_id', $courtId)->delete();
        return true;
    }

    /**
     * Summary stats for dashboard KPI & Analytics
     */
    public function getSummaryStats(): array
    {
        $summaryRow = $this->db->table('courts')
            ->select("
                COUNT(*) as total_courts,
                SUM(CASE WHEN availability_status = 'Tersedia' THEN 1 ELSE 0 END) as available_courts,
                SUM(CASE WHEN availability_status = 'Booked' THEN 1 ELSE 0 END) as booked_courts,
                SUM(CASE WHEN availability_status = 'Sedang Dipakai' THEN 1 ELSE 0 END) as active_courts,
                ROUND(AVG(gmaps_rating)::numeric, 2) as avg_rating,
                ROUND(AVG(hourly_rate_idr)::numeric, 0) as avg_rate
            ")
            ->get()
            ->getRowArray();

        $byCategory = $this->db->table('courts c')
            ->select('pc.category_name, COUNT(c.court_id) as count')
            ->join('price_categories pc', 'pc.category_id = c.price_category_id', 'left')
            ->groupBy('pc.category_name')
            ->get()
            ->getResultArray();

        $totalBookings = $this->db->table('bookings')->countAllResults();

        return [
            'total_courts'     => (int) ($summaryRow['total_courts'] ?? 0),
            'available_courts' => (int) ($summaryRow['available_courts'] ?? 0),
            'booked_courts'    => (int) ($summaryRow['booked_courts'] ?? 0),
            'active_courts'    => (int) ($summaryRow['active_courts'] ?? 0),
            'avg_rating'       => (float) ($summaryRow['avg_rating'] ?? 4.70),
            'avg_rate_idr'     => (int) ($summaryRow['avg_rate'] ?? 130000),
            'total_bookings'   => $totalBookings,
            'by_category'      => $byCategory,
        ];
    }

    /**
     * Format row from vw_courts_detail for JSON & frontend
     */
    private function formatCourtRow(array $r): array
    {
        $facilities = [];
        if (isset($r['facilities_json'])) {
            $facilities = is_string($r['facilities_json']) ? json_decode($r['facilities_json'], true) : $r['facilities_json'];
        }

        $facIds = [];
        if (isset($r['facility_ids'])) {
            if (is_array($r['facility_ids'])) {
                $facIds = array_map('intval', $r['facility_ids']);
            } elseif (is_string($r['facility_ids'])) {
                $clean = trim($r['facility_ids'], '{}');
                $facIds = ($clean === '') ? [] : array_map('intval', explode(',', $clean));
            }
        }

        $facilityNames = [];
        if (! empty($facilities) && is_array($facilities)) {
            foreach ($facilities as $f) {
                if (is_array($f) && isset($f['facility_name'])) {
                    $facilityNames[] = $f['facility_name'];
                } elseif (is_string($f)) {
                    $facilityNames[] = $f;
                }
            }
        }

        return [
            // Flat aliases for frontend
            'id'                        => $r['court_code'],
            'name'                      => $r['court_name'],
            'venue'                     => $r['venue_name'],
            'rating'                    => (float) $r['gmaps_rating'],
            'reviews'                   => (int) $r['gmaps_review_count'],
            'address'                   => $r['address'],
            'district'                  => $r['district_name'] ?? 'Kota Medan',
            'lat'                       => (float) $r['latitude'],
            'lng'                       => (float) $r['longitude'],
            'phone'                     => $r['phone_number'],
            'price'                     => (int) $r['hourly_rate_idr'],
            'open_time'                 => substr((string) ($r['open_time'] ?? '08:00:00'), 0, 5),
            'close_time'                => substr((string) ($r['close_time'] ?? '23:00:00'), 0, 5),
            'status'                    => $r['availability_status'],
            'price_category'            => $r['price_category_name'] ?? 'Standar',
            'surface'                   => $r['surface_name'] ?? 'Rumput Sintetis',
            'facility_names'            => $facilityNames,

            // Structured REST API v1 fields
            'court_id'                  => (int) $r['court_id'],
            'court_code'                => $r['court_code'],
            'court_name'                => $r['court_name'],
            'venue_name'                => $r['venue_name'],
            'gmaps_rating'              => (float) $r['gmaps_rating'],
            'gmaps_review_count'        => (int) $r['gmaps_review_count'],
            'latitude'                  => (float) $r['latitude'],
            'longitude'                 => (float) $r['longitude'],
            'phone_number'              => $r['phone_number'],
            'hourly_rate_idr'           => (int) $r['hourly_rate_idr'],
            'availability_status'       => $r['availability_status'],
            'version'                   => (int) $r['version'],
            'price_category_detail'     => [
                'id'           => ! empty($r['price_category_id']) ? (int) $r['price_category_id'] : null,
                'name'         => $r['price_category_name'] ?? null,
                'min_rate_idr' => isset($r['price_category_min']) ? (int) $r['price_category_min'] : null,
                'max_rate_idr' => isset($r['price_category_max']) && $r['price_category_max'] !== null ? (int) $r['price_category_max'] : null,
            ],
            'district_detail'           => [
                'id'   => ! empty($r['district_id']) ? (int) $r['district_id'] : null,
                'code' => $r['district_code'] ?? null,
                'name' => $r['district_name'] ?? null,
            ],
            'surface_detail'            => [
                'id'   => ! empty($r['surface_id']) ? (int) $r['surface_id'] : null,
                'code' => $r['surface_code'] ?? null,
                'name' => $r['surface_name'] ?? null,
            ],
            'facilities'                => $facilities,
            'facility_ids'              => $facIds,
            'facilities_text'           => $r['facilities_text'] ?? '',
            'internal_reviews'          => [
                'avg_rating'   => $r['internal_avg_rating'] !== null ? (float) $r['internal_avg_rating'] : null,
                'review_count' => (int) ($r['internal_review_count'] ?? 0),
            ],
            'active_booking_date'       => isset($r['active_booking_date']) && $r['active_booking_date'] !== null ? (string) $r['active_booking_date'] : null,
            'active_booking_start_time' => isset($r['active_booking_start_time']) && $r['active_booking_start_time'] !== null ? substr((string) $r['active_booking_start_time'], 0, 5) : null,
            'active_booking_end_time'   => isset($r['active_booking_end_time']) && $r['active_booking_end_time'] !== null ? substr((string) $r['active_booking_end_time'], 0, 5) : null,
            'active_booking_status'     => $r['active_booking_status'] ?? null,
        ];
    }
}
