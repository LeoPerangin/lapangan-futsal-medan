<?php

namespace App\Controllers\Api\V1;

use App\Libraries\WeatherService;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class WeatherController extends BaseApiController
{
    /**
     * GET /api/v1/weather
     * Optional query params: q, kota_id, refresh (1|true)
     */
    public function index(): ResponseInterface
    {
        $qRaw      = $this->request->getGet('q');
        $q         = is_string($qRaw) ? $qRaw : null;
        $kotaIdRaw = $this->request->getGet('kota_id');
        $kotaId    = is_numeric($kotaIdRaw) ? (int) $kotaIdRaw : null;
        $refresh   = in_array($this->request->getGet('refresh'), ['1', 'true'], true);

        try {
            $result = (new WeatherService())->findByFilter($q, $kotaId, $refresh);

            return $this->respondSuccess(
                $result['items'],
                'Data cuaca wilayah berhasil dimuat.',
                200,
                [
                    'source'     => 'app-cuaca',
                    'cached'     => $result['cached'],
                    'fetched_at' => $result['fetched_at'],
                    'total'      => $result['total'],
                ]
            );
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? (int) $e->getCode() : 502;
            return $this->respondError($e->getMessage(), $code);
        }
    }

    /**
     * GET /api/v1/weather/medan
     * Optional query param: refresh (1|true)
     */
    public function medan(): ResponseInterface
    {
        $refresh = in_array($this->request->getGet('refresh'), ['1', 'true'], true);

        try {
            $summary = (new WeatherService())->getMedanSummary($refresh);

            if ($summary['medan'] === null) {
                return $this->respondError('Data cuaca untuk Kota Medan tidak ditemukan pada layanan cuaca.', 404);
            }

            return $this->respondSuccess(
                $summary,
                'Data cuaca Kota Medan berhasil dimuat.',
                200,
                [
                    'source'     => 'app-cuaca',
                    'cached'     => $summary['cached'],
                    'fetched_at' => $summary['fetched_at'],
                ]
            );
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? (int) $e->getCode() : 502;
            return $this->respondError($e->getMessage(), $code);
        }
    }
}
