<?php

namespace App\Controllers\Api\V1;

use App\Libraries\DbTransactionRunner;
use App\Libraries\PgErrorMapper;
use App\Models\BookingContactModel;
use App\Models\BookingModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class BookingController extends BaseApiController
{
    /**
     * GET /api/v1/bookings
     */
    public function index(): ResponseInterface
    {
        $model = new BookingModel();
        $user = $this->getCurrentUser();
        $role = $user['role'] ?? 'penyewa';
        $userId = (int) ($user['sub'] ?? 0);

        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 15);

        $filters = [
            'status'       => $this->request->getGet('status'),
            'booking_date' => $this->request->getGet('booking_date'),
        ];

        if ($role === 'penyewa') {
            $filters['customer_id'] = $userId;
        } elseif ($role === 'pengelola') {
            $courtId = $model->getCourtIdByUserId($userId);
            $filters['court_id'] = $courtId ?? -1;
        } else {
            if ($this->request->getGet('customer_id')) {
                $filters['customer_id'] = (int) $this->request->getGet('customer_id');
            }
            if ($this->request->getGet('court_id')) {
                $filters['court_id'] = (int) $this->request->getGet('court_id');
            }
        }

        try {
            $result = $model->getBookings($filters, $page, $perPage);
            return $this->respondSuccess($result['items'], 'Daftar booking lapangan futsal berhasil dimuat.', 200, $result['meta']);
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * GET /api/v1/bookings/{id}
     */
    public function show(int $id): ResponseInterface
    {
        $model = new BookingModel();
        $user = $this->getCurrentUser();
        $role = $user['role'] ?? 'penyewa';
        $userId = (int) ($user['sub'] ?? 0);

        try {
            $booking = $model->getBookingDetail($id);
            if (! $booking) {
                return $this->respondError("Booking dengan ID {$id} tidak ditemukan.", 404);
            }

            if ($role === 'penyewa' && (int) $booking['customer_id'] !== $userId) {
                return $this->respondError('Akses ditolak: Anda tidak memiliki izin untuk melihat booking ini.', 403);
            }
            if ($role === 'pengelola') {
                $courtId = $model->getCourtIdByUserId($userId);
                if (! $courtId || (int) $booking['court_id'] !== $courtId) {
                    return $this->respondError('Akses ditolak: Anda tidak memiliki izin untuk melihat booking lapangan lain.', 403);
                }
            }

            $contactModel = new BookingContactModel();
            $contactsRes = $contactModel->getContacts(['booking_id' => $id], 1, 20);
            $booking['contacts'] = $contactsRes['items'];

            return $this->respondSuccess($booking, 'Detail booking lapangan futsal berhasil dimuat.');
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * POST /api/v1/bookings
     */
    public function create(): ResponseInterface
    {
        $payload = $this->getJsonPayload();
        $user = $this->getCurrentUser();
        $role = $user['role'] ?? 'penyewa';
        $userId = (int) ($user['sub'] ?? 0);

        $rules = [
            'court_id'     => 'required|numeric',
            'booking_date' => 'required|valid_date[Y-m-d]',
            'start_time'   => 'required|regex_match[/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/]',
            'end_time'     => 'required|regex_match[/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/]',
            'player_count' => 'permit_empty|numeric|greater_than[0]',
            'team_name'    => 'permit_empty|max_length[100]',
            'notes'        => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validateData($payload, $rules)) {
            return $this->respondError('Validasi data booking lapangan gagal.', 422, $this->getValidationErrors());
        }

        if (strtotime('1970-01-01 ' . $payload['end_time']) <= strtotime('1970-01-01 ' . $payload['start_time'])) {
            return $this->respondError('Jam selesai harus lebih besar dari jam mulai.', 422, [
                'end_time' => 'Jam selesai harus > jam mulai.',
            ]);
        }

        if ($role === 'penyewa' || empty($payload['customer_id'])) {
            $payload['customer_id'] = $userId;
        }

        $model = new BookingModel();
        $dbRole = ($role === 'admin') ? 'role_futsal_admin' : 'role_futsal_mobile';

        try {
            $created = DbTransactionRunner::runAsRole($dbRole, $userId, function () use ($model, $payload) {
                return $model->createBooking($payload);
            });

            return $this->respondSuccess($created, 'Booking lapangan futsal berhasil dibuat.', 201);
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * PATCH /api/v1/bookings/{id}/status
     */
    public function updateStatus(int $id): ResponseInterface
    {
        $payload = $this->getJsonPayload();
        $user = $this->getCurrentUser();
        $role = $user['role'] ?? 'penyewa';
        $userId = (int) ($user['sub'] ?? 0);

        if (! isset($payload['version'])) {
            return $this->respondError(
                "Field 'version' wajib disertakan untuk mekanisme concurrency control (Optimistic Locking).",
                422,
                ['version' => 'Versi booking saat ini wajib dikirim.']
            );
        }

        $newStatus = trim((string) ($payload['status'] ?? ''));
        $allowedStatuses = ['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'];

        if (! in_array($newStatus, $allowedStatuses, true)) {
            return $this->respondError('Status yang diminta tidak valid.', 422, [
                'status' => 'Status harus salah satu dari: ' . implode(', ', $allowedStatuses),
            ]);
        }

        $model = new BookingModel();
        $booking = $model->getBookingDetail($id);
        if (! $booking) {
            return $this->respondError("Booking dengan ID {$id} tidak ditemukan.", 404);
        }

        if ($role === 'penyewa') {
            if ((int) $booking['customer_id'] !== $userId) {
                return $this->respondError('Akses ditolak: Anda bukan pemilik booking ini.', 403);
            }
            if ($newStatus !== 'cancelled') {
                return $this->respondError("Penyewa hanya diizinkan mengubah status menjadi 'cancelled' (membatalkan).", 403);
            }
        } elseif ($role === 'pengelola') {
            $courtId = $model->getCourtIdByUserId($userId);
            if (! $courtId || (int) $booking['court_id'] !== $courtId) {
                return $this->respondError('Akses ditolak: Anda hanya dapat mengelola booking untuk lapangan Anda.', 403);
            }
        }

        $expectedVersion = (int) $payload['version'];
        $cancelReason = isset($payload['cancel_reason']) ? trim((string) $payload['cancel_reason']) : null;
        $dbRole = ($role === 'admin') ? 'role_futsal_admin' : 'role_futsal_mobile';

        try {
            $updated = DbTransactionRunner::runAsRole($dbRole, $userId, function () use ($model, $id, $newStatus, $expectedVersion, $userId, $cancelReason) {
                return $model->updateBookingStatus($id, $newStatus, $expectedVersion, $userId, $cancelReason);
            });

            return $this->respondSuccess($updated, "Status booking {$booking['booking_code']} berhasil diperbarui menjadi {$newStatus}.");
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }
}
