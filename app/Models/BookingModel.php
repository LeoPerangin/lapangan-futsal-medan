<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table            = 'bookings';
    protected $primaryKey       = 'booking_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    /**
     * Retrieve paginated bookings from vw_bookings_detail
     */
    public function getBookings(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $offset = ($page - 1) * $perPage;

        $builder = $this->db->table('vw_bookings_detail');

        if (! empty($filters['status']) && $filters['status'] !== 'ALL') {
            $builder->where('status', trim((string) $filters['status']));
        }
        if (! empty($filters['customer_id'])) {
            $builder->where('customer_id', (int) $filters['customer_id']);
        }
        if (! empty($filters['court_id'])) {
            $builder->where('court_id', (int) $filters['court_id']);
        }
        if (! empty($filters['booking_date'])) {
            $builder->where('booking_date', trim((string) $filters['booking_date']));
        }

        $totalBuilder = clone $builder;
        $total = $totalBuilder->countAllResults(false);

        $items = $builder->orderBy('booking_id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map([$this, 'formatBookingRow'], $items);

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
     * Retrieve single booking detail
     */
    public function getBookingDetail(int $bookingId): ?array
    {
        $row = $this->db->table('vw_bookings_detail')
            ->where('booking_id', $bookingId)
            ->get()
            ->getRowArray();

        return is_array($row) ? $this->formatBookingRow($row) : null;
    }

    /**
     * Normalize PostgreSQL types on booking detail view rows
     */
    private function formatBookingRow(array $row): array
    {
        foreach (['booking_id', 'customer_id', 'court_id', 'duration_hours', 'hourly_rate_idr', 'total_price_idr', 'player_count', 'version', 'contact_count'] as $intKey) {
            if (array_key_exists($intKey, $row) && $row[$intKey] !== null) {
                $row[$intKey] = (int) $row[$intKey];
            }
        }
        if (isset($row['start_time'])) {
            $row['start_time'] = substr((string) $row['start_time'], 0, 5);
        }
        if (isset($row['end_time'])) {
            $row['end_time'] = substr((string) $row['end_time'], 0, 5);
        }
        if (array_key_exists('customer_verified', $row)) {
            $row['customer_verified'] = UserModel::toPgBool($row['customer_verified']);
        }
        return $row;
    }

    /**
     * Find court_id owned by a user account (role = pengelola)
     */
    public function getCourtIdByUserId(int $userId): ?int
    {
        $row = $this->db->table('courts')
            ->select('court_id')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        return $row ? (int) $row['court_id'] : null;
    }

    /**
     * Create hourly futsal booking using ACID Stored Function fn_create_booking
     */
    public function createBooking(array $data): array
    {
        $customerId  = (int) ($data['customer_id'] ?? 0);
        $courtId     = (int) ($data['court_id'] ?? 0);
        $bookingDate = (string) ($data['booking_date'] ?? '');
        $startTime   = (string) ($data['start_time'] ?? '');
        $endTime     = (string) ($data['end_time'] ?? '');
        $playerCount = (int) ($data['player_count'] ?? 10);
        $teamName    = isset($data['team_name']) && trim((string) $data['team_name']) !== ''
            ? trim((string) $data['team_name'])
            : null;
        $notes       = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;

        $sql = 'SELECT * FROM fn_create_booking(?, ?, ?::DATE, ?::TIME, ?::TIME, ?::SMALLINT, ?, ?)';
        $query = $this->db->query($sql, [
            $customerId,
            $courtId,
            $bookingDate,
            $startTime,
            $endTime,
            $playerCount,
            $teamName,
            $notes,
        ]);

        $created = $query->getRowArray();
        $bookingId = (int) ($created['out_booking_id'] ?? ($created['booking_id'] ?? 0));

        return $this->getBookingDetail($bookingId) ?? $created ?? [];
    }

    /**
     * Update booking status with Optimistic Locking using fn_update_booking_status
     */
    public function updateBookingStatus(
        int $bookingId,
        string $newStatus,
        int $expectedVersion,
        ?int $changedBy = null,
        ?string $cancelReason = null
    ): array {
        $reason = ($cancelReason !== null && trim($cancelReason) !== '') ? trim($cancelReason) : null;
        $sql = 'SELECT * FROM fn_update_booking_status(?, ?, ?, ?, ?)';
        $query = $this->db->query($sql, [$bookingId, $expectedVersion, trim($newStatus), $reason, $changedBy ?? 1]);
        $updated = $query->getRowArray();

        return $this->getBookingDetail($bookingId) ?? $updated ?? [];
    }
}
