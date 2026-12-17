<?php

namespace App\Controllers\Api\V1;

use App\Libraries\DbTransactionRunner;
use App\Libraries\PgErrorMapper;
use App\Libraries\PhoneNormalizer;
use App\Models\CourtModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class CourtController extends BaseApiController
{
    /**
     * GET /api/v1/courts
     */
    public function index(): ResponseInterface
    {
        $model = new CourtModel();

        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = (int) ($this->request->getGet('per_page') ?? 15);

        $filters = [
            'status'            => $this->request->getGet('status'),
            'price_category_id' => $this->request->getGet('price_category_id'),
            'district_id'       => $this->request->getGet('district_id'),
            'surface_id'        => $this->request->getGet('surface_id'),
            'facility_id'       => $this->request->getGet('facility_id'),
            'min_rate'          => $this->request->getGet('min_rate'),
            'max_rate'          => $this->request->getGet('max_rate'),
            'min_rating'        => $this->request->getGet('min_rating'),
            'q'                 => $this->request->getGet('q'),
            'sort'              => $this->request->getGet('sort'),
        ];

        try {
            $result = $model->getFilteredCourts($filters, $page, $perPage);
            return $this->respondSuccess($result['items'], 'Daftar lapangan futsal Medan berhasil dimuat.', 200, $result['meta']);
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * GET /api/v1/courts/{id}
     */
    public function show(string $id): ResponseInterface
    {
        $model = new CourtModel();
        try {
            $court = $model->getCourtDetail($id);
            if (! $court) {
                return $this->respondError("Lapangan futsal '{$id}' tidak ditemukan.", 404);
            }
            return $this->respondSuccess($court, 'Detail lapangan futsal berhasil dimuat.');
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * POST /api/v1/courts
     */
    public function create(): ResponseInterface
    {
        $payload = $this->getJsonPayload();

        $rules = [
            'court_name'          => 'required|min_length[3]|max_length[150]',
            'venue_name'          => 'required|min_length[3]|max_length[150]',
            'address'             => 'required|min_length[5]|max_length[500]',
            'phone_number'        => 'permit_empty|max_length[25]',
            'hourly_rate_idr'     => 'required|numeric|greater_than[0]',
            'price_category_id'   => 'required|numeric',
            'district_id'         => 'required|numeric',
            'surface_id'          => 'required|numeric',
            'availability_status' => 'permit_empty|in_list[Tersedia,Sedang Dipakai,Booked]',
            'gmaps_rating'        => 'permit_empty|numeric|greater_than_equal_to[0]|less_than_equal_to[5]',
            'gmaps_review_count'  => 'permit_empty|integer|greater_than_equal_to[0]',
            'open_time'           => 'permit_empty',
            'close_time'          => 'permit_empty',
            'latitude'            => 'permit_empty|numeric',
            'longitude'           => 'permit_empty|numeric',
        ];

        if (! $this->validateData($payload, $rules)) {
            return $this->respondError('Validasi data lapangan futsal gagal.', 422, $this->getValidationErrors());
        }

        $rawPhone = trim((string) ($payload['phone_number'] ?? ''));
        if ($rawPhone !== '') {
            $normalizedPhone = PhoneNormalizer::normalize($rawPhone);
            if (! PhoneNormalizer::isValid($normalizedPhone)) {
                return $this->respondError('Format nomor telepon lapangan tidak valid.', 422, [
                    'phone_number' => 'Gunakan nomor HP Indonesia/internasional yang valid, contoh: 081234567890 atau +6281234567890.',
                ]);
            }
        }

        $facilityIds = $payload['facility_ids'] ?? [];
        if (! is_array($facilityIds)) {
            $facilityIds = [];
        }

        $userId = $this->getCurrentUserId();
        $model = new CourtModel();

        try {
            $created = DbTransactionRunner::runAsRole('role_futsal_admin', $userId, function () use ($model, $payload, $facilityIds) {
                return $model->createCourt($payload, $facilityIds);
            });

            return $this->respondSuccess($created, 'Lapangan futsal baru berhasil ditambahkan.', 201);
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * PUT /api/v1/courts/{id}
     */
    public function update(int $id): ResponseInterface
    {
        $payload = $this->getJsonPayload();

        $rules = [
            'version'             => 'required|integer',
            'court_name'          => 'permit_empty|min_length[3]|max_length[150]',
            'venue_name'          => 'permit_empty|min_length[3]|max_length[150]',
            'address'             => 'permit_empty|min_length[5]|max_length[500]',
            'phone_number'        => 'permit_empty|max_length[25]',
            'hourly_rate_idr'     => 'permit_empty|numeric|greater_than[0]',
            'availability_status' => 'permit_empty|in_list[Tersedia,Sedang Dipakai,Booked]',
            'gmaps_rating'        => 'permit_empty|numeric|greater_than_equal_to[0]|less_than_equal_to[5]',
            'gmaps_review_count'  => 'permit_empty|integer|greater_than_equal_to[0]',
            'open_time'           => 'permit_empty',
            'close_time'          => 'permit_empty',
            'price_category_id'   => 'permit_empty|numeric',
            'district_id'         => 'permit_empty|numeric',
            'surface_id'          => 'permit_empty|numeric',
            'latitude'            => 'permit_empty|numeric',
            'longitude'           => 'permit_empty|numeric',
        ];

        if (! $this->validateData($payload, $rules)) {
            return $this->respondError('Validasi data pembaruan lapangan gagal.', 422, $this->getValidationErrors());
        }

        $rawPhone = isset($payload['phone_number']) ? trim((string) $payload['phone_number']) : '';
        if ($rawPhone !== '') {
            $normalizedPhone = PhoneNormalizer::normalize($rawPhone);
            if (! PhoneNormalizer::isValid($normalizedPhone)) {
                return $this->respondError('Format nomor telepon lapangan tidak valid.', 422, [
                    'phone_number' => 'Gunakan nomor HP Indonesia/internasional yang valid, contoh: 081234567890 atau +6281234567890.',
                ]);
            }
        }

        $expectedVersion = (int) $payload['version'];
        $facilityIds = isset($payload['facility_ids']) && is_array($payload['facility_ids']) ? $payload['facility_ids'] : null;

        $userId = $this->getCurrentUserId();
        $model = new CourtModel();

        try {
            $updated = DbTransactionRunner::runAsRole('role_futsal_admin', $userId, function () use ($model, $id, $payload, $facilityIds, $expectedVersion) {
                return $model->updateCourt($id, $payload, $facilityIds, $expectedVersion);
            });

            return $this->respondSuccess($updated, 'Data lapangan futsal berhasil diperbarui.');
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }

    /**
     * DELETE /api/v1/courts/{id}
     */
    public function delete(int $id): ResponseInterface
    {
        $userId = $this->getCurrentUserId();
        $model = new CourtModel();

        try {
            DbTransactionRunner::runAsRole('role_futsal_admin', $userId, function () use ($model, $id) {
                return $model->deleteCourt($id);
            });

            return $this->respondSuccess(null, "Lapangan futsal dengan ID {$id} berhasil dihapus.");
        } catch (Throwable $e) {
            return PgErrorMapper::toResponse($e);
        }
    }
}
