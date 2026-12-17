<?php

namespace App\Controllers\Api\V1;

use App\Libraries\DbTransactionRunner;
use App\Libraries\PgErrorMapper;
use App\Libraries\PhoneNormalizer;
use App\Models\BookingContactModel;
use App\Models\BookingModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class BookingContactController extends BaseApiController
{
    /**
     * GET /api/v1/booking-contacts
     */
    public function index(): ResponseInterface
    {
        $user   = $this->getCurrentUser();
        $role   = strtolower((string) ($user['role'] ?? 'penyewa'));
        $userId = (int) ($user['sub'] ?? 0);

        $page    = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 30);

        $filters = [
            'booking_id'          => $this->request->getGet('booking_id'),
            'confirmation_status' => $this->request->getGet('confirmation_status'),
            'q'                   => $this->request->getGet('q'),
        ];

        $bookingModel = new BookingModel();
        if ($role === 'penyewa') {
            $filters['customer_id'] = $userId;
        } elseif ($role === 'pengelola') {
            $courtId = $bookingModel->getCourtIdByUserId($userId);
            $filters['court_id'] = $courtId ?? -1;
        }

        try {
            $model = new BookingContactModel();
            $result = $model->getContacts($filters, $page, $perPage);
            return $this->respondSuccess($result['items'], 'Daftar kontak komunikasi booking berhasil dimuat.', 200, $result['meta']);
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * POST /api/v1/booking-contacts
     */
    public function create(): ResponseInterface
    {
        $payload = $this->getJsonPayload();
        $user    = $this->getCurrentUser();
        $role    = strtolower((string) ($user['role'] ?? 'penyewa'));
        $userId  = (int) ($user['sub'] ?? 0);

        $rules = [
            'booking_id'        => 'required|numeric',
            'inquiry_message'   => 'required|min_length[3]|max_length[1000]',
            'preferred_channel' => 'permit_empty|in_list[whatsapp,phone,email]',
            'contact_phone'     => 'permit_empty|max_length[25]',
            'contact_email'     => 'permit_empty|valid_email|max_length[100]',
        ];

        if (! $this->validateData($payload, $rules)) {
            return $this->respondError('Validasi data kontak/pesan booking gagal.', 422, $this->getValidationErrors());
        }

        $bookingId = (int) $payload['booking_id'];
        $bookingModel = new BookingModel();
        $booking = $bookingModel->getBookingDetail($bookingId);
        if (! $booking) {
            return $this->respondError("Booking dengan ID {$bookingId} tidak ditemukan.", 404);
        }

        if ($role === 'penyewa' && (int) $booking['customer_id'] !== $userId) {
            return $this->respondError('Akses ditolak: Anda hanya dapat mengirim kontak untuk booking milik Anda.', 403);
        }
        if ($role === 'pengelola') {
            $courtId = $bookingModel->getCourtIdByUserId($userId);
            if (! $courtId || (int) $booking['court_id'] !== $courtId) {
                return $this->respondError('Akses ditolak: Booking ini bukan milik lapangan Anda.', 403);
            }
        }

        $userModel = new UserModel();
        $currentUserRow = $userModel->find($userId);
        $rawPhone = trim((string) ($payload['contact_phone'] ?? ($currentUserRow['phone_number'] ?? '')));
        $normalizedPhone = PhoneNormalizer::normalize($rawPhone);

        if (! PhoneNormalizer::isValid($normalizedPhone)) {
            return $this->respondError('Nomor HP kontak tidak valid.', 422, [
                'contact_phone' => 'Masukkan nomor HP yang valid (misal 081234567890 atau +6281234567890).',
            ]);
        }

        $contactEmail = trim((string) ($payload['contact_email'] ?? ($currentUserRow['email'] ?? '')));
        $channel = strtolower(trim((string) ($payload['preferred_channel'] ?? 'whatsapp')));
        if ($channel === '') {
            $channel = 'whatsapp';
        }

        $insertPayload = [
            'booking_id'        => $bookingId,
            'customer_id'       => (int) $booking['customer_id'],
            'court_id'          => (int) $booking['court_id'],
            'contact_phone'     => $normalizedPhone,
            'contact_email'     => $contactEmail !== '' ? $contactEmail : null,
            'preferred_channel' => $channel,
            'sender_role'       => in_array($role, ['penyewa', 'pengelola', 'admin'], true) ? $role : 'penyewa',
            'inquiry_message'   => trim((string) $payload['inquiry_message']),
        ];

        $contactModel = new BookingContactModel();
        $dbRole = ($role === 'admin') ? 'role_futsal_admin' : 'role_futsal_mobile';

        try {
            $created = DbTransactionRunner::runAsRole($dbRole, $userId, static function () use ($contactModel, $insertPayload) {
                return $contactModel->createContact($insertPayload);
            });

            return $this->respondSuccess($created, 'Pesan kontak booking berhasil dikirim dan menunggu konfirmasi.', 201);
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * PATCH /api/v1/booking-contacts/{id}/confirm
     */
    public function confirm(int $id): ResponseInterface
    {
        $payload = $this->getJsonPayload();
        $adminId = $this->getCurrentUserId();

        $rules = [
            'confirmation_status' => 'required|in_list[unverified,contacted,confirmed]',
            'admin_note'          => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validateData($payload, $rules)) {
            return $this->respondError('Validasi konfirmasi kontak gagal.', 422, $this->getValidationErrors());
        }

        $contactModel = new BookingContactModel();
        try {
            $updated = DbTransactionRunner::runAsRole('role_futsal_admin', $adminId, static function () use ($contactModel, $id, $payload, $adminId) {
                return $contactModel->confirmContact(
                    $id,
                    (string) $payload['confirmation_status'],
                    (int) $adminId,
                    $payload['admin_note'] ?? null
                );
            });

            if (! $updated) {
                return $this->respondError("Kontak booking dengan ID {$id} tidak ditemukan.", 404);
            }

            return $this->respondSuccess($updated, 'Status konfirmasi kontak booking berhasil diperbarui.');
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }
}
