<?php

namespace App\Libraries;

use RuntimeException;
use Throwable;

/**
 * Server-to-server client for App B (app-cuaca) read-only weather REST API.
 */
class WeatherService
{
    private const CACHE_KEY = 'futsalmedan_app_cuaca_all';

    private const NEARBY_REGIONS = [
        'KOTA BINJAI',
        'KABUPATEN DELI SERDANG',
        'KABUPATEN SERDANG BEDAGAI',
    ];

    private string $baseUrl;
    private string $apiKey;
    private int $timeout;
    private int $cacheTtl;

    /** @var callable|null */
    private $httpClient;

    private bool $useCache;

    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?int $timeout = null,
        ?int $cacheTtl = null,
        ?callable $httpClient = null,
        bool $useCache = true
    ) {
        $resolvedBaseUrl = $baseUrl ?? (string) (env('APP_CUACA_BASE_URL') ?: 'https://app-cuaca.wrldapp.xyz');
        $resolvedApiKey  = $apiKey ?? (string) (env('APP_CUACA_KEY') ?: '');
        $resolvedTimeout = $timeout ?? (int) (env('APP_CUACA_TIMEOUT') ?: 15);
        $resolvedTtl     = $cacheTtl ?? (int) (env('APP_CUACA_CACHE_TTL') ?: 300);

        $this->baseUrl    = rtrim(trim($resolvedBaseUrl), '/');
        $this->apiKey     = trim($resolvedApiKey);
        $this->timeout    = max(1, $resolvedTimeout);
        $this->cacheTtl   = max(0, $resolvedTtl);
        $this->httpClient = $httpClient;
        $this->useCache   = $useCache;
    }

    /**
     * Fetch all weather records from App B (with optional cache bypass).
     *
     * @return array{items: list<array<string, mixed>>, cached: bool, fetched_at: string}
     */
    public function fetchAll(bool $forceRefresh = false): array
    {
        if ($this->useCache && ! $forceRefresh) {
            $cached = cache()->get(self::CACHE_KEY);
            if (is_array($cached) && isset($cached['items']) && is_array($cached['items'])) {
                return [
                    'items'      => $cached['items'],
                    'cached'     => true,
                    'fetched_at' => (string) ($cached['fetched_at'] ?? gmdate('c')),
                ];
            }
        }

        if ($this->apiKey === '') {
            throw new RuntimeException('Konfigurasi APP_CUACA_KEY belum diatur di environment server.', 500);
        }

        $url = $this->baseUrl . '/api/cuaca';
        $headers = [
            'Accept: application/json',
            'X-API-KEY: ' . $this->apiKey,
        ];

        $response = $this->httpGet($url, $headers, $this->timeout);
        $statusCode = (int) ($response['status'] ?? 0);

        if ($statusCode === 0) {
            throw new RuntimeException('Tidak dapat terhubung ke layanan cuaca App B.', 502);
        }

        if ($statusCode === 401 || $statusCode === 403) {
            throw new RuntimeException('Autentikasi ke layanan cuaca App B gagal (API Key tidak valid).', 502);
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException("Layanan cuaca App B mengembalikan status HTTP {$statusCode}.", 502);
        }

        $decoded = json_decode((string) ($response['body'] ?? ''), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Format respons dari layanan cuaca App B tidak valid.', 502);
        }

        $items = [];
        foreach ($decoded as $row) {
            if (is_array($row)) {
                $items[] = $this->normalizeItem($row);
            }
        }

        $fetchedAt = gmdate('c');
        if ($this->useCache && $this->cacheTtl > 0) {
            cache()->save(self::CACHE_KEY, [
                'items'      => $items,
                'fetched_at' => $fetchedAt,
            ], $this->cacheTtl);
        }

        return [
            'items'      => $items,
            'cached'     => false,
            'fetched_at' => $fetchedAt,
        ];
    }

    /**
     * Get the latest Kota Medan weather summary plus nearby Greater Medan regions.
     *
     * @return array<string, mixed>
     */
    public function getMedanSummary(bool $forceRefresh = false): array
    {
        $result = $this->fetchAll($forceRefresh);
        $items  = $result['items'];

        $medanCandidates = array_values(array_filter(
            $items,
            static fn (array $item): bool => stripos((string) ($item['nama'] ?? ''), 'MEDAN') !== false
        ));

        usort($medanCandidates, static function (array $a, array $b): int {
            $cmp = self::compareTimestampDesc($a['waktu'] ?? null, $b['waktu'] ?? null);
            if ($cmp !== 0) {
                return $cmp;
            }

            $aExact = strcasecmp((string) ($a['nama'] ?? ''), 'KOTA MEDAN') === 0 ? 1 : 0;
            $bExact = strcasecmp((string) ($b['nama'] ?? ''), 'KOTA MEDAN') === 0 ? 1 : 0;
            return $bExact <=> $aExact;
        });

        $medan = $medanCandidates[0] ?? null;

        $nearbyByName = [];
        foreach ($items as $item) {
            $upperName = strtoupper((string) ($item['nama'] ?? ''));
            if (! in_array($upperName, self::NEARBY_REGIONS, true)) {
                continue;
            }

            if (
                ! isset($nearbyByName[$upperName])
                || self::compareTimestampDesc($item['waktu'] ?? null, $nearbyByName[$upperName]['waktu'] ?? null) < 0
            ) {
                $nearbyByName[$upperName] = $item;
            }
        }

        $nearby = [];
        foreach (self::NEARBY_REGIONS as $regionName) {
            if (isset($nearbyByName[$regionName])) {
                $nearby[] = $nearbyByName[$regionName];
            }
        }

        return [
            'medan'      => $medan,
            'nearby'     => $nearby,
            'source'     => 'app-cuaca',
            'cached'     => $result['cached'],
            'fetched_at' => $result['fetched_at'],
        ];
    }

    /**
     * Non-throwing wrapper for SSR page rendering.
     *
     * @return array<string, mixed>|null
     */
    public function getMedanSummarySafe(bool $forceRefresh = false): ?array
    {
        try {
            return $this->getMedanSummary($forceRefresh);
        } catch (Throwable $e) {
            log_message('warning', 'WeatherService error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Filter weather records by city name query and/or kota_id.
     *
     * @return array{items: list<array<string, mixed>>, cached: bool, fetched_at: string, total: int}
     */
    public function findByFilter(?string $query = null, ?int $kotaId = null, bool $forceRefresh = false): array
    {
        $result   = $this->fetchAll($forceRefresh);
        $trimmedQ = trim((string) $query);

        $filtered = array_values(array_filter(
            $result['items'],
            static function (array $item) use ($trimmedQ, $kotaId): bool {
                if ($kotaId !== null && (int) ($item['kota_id'] ?? 0) !== $kotaId) {
                    return false;
                }
                if ($trimmedQ !== '' && stripos((string) ($item['nama'] ?? ''), $trimmedQ) === false) {
                    return false;
                }
                return true;
            }
        ));

        return [
            'items'      => $filtered,
            'cached'     => $result['cached'],
            'fetched_at' => $result['fetched_at'],
            'total'      => count($filtered),
        ];
    }

    /**
     * Classify temperature and rainfall into futsal-friendly condition metadata.
     *
     * @return array{kondisi: string, kategori: string, is_hujan: bool, rekomendasi_futsal: string}
     */
    public static function classifyWeather(?float $suhu, ?float $hujan): array
    {
        if ($hujan === null && $suhu === null) {
            return [
                'kategori'           => 'unknown',
                'kondisi'            => 'Data Belum Tersedia',
                'is_hujan'           => false,
                'rekomendasi_futsal' => 'Cek kondisi cuaca lokal sebelum bermain.',
            ];
        }

        if ($hujan !== null && $hujan >= 2.0) {
            return [
                'kategori'           => 'heavy_rain',
                'kondisi'            => 'Hujan Deras',
                'is_hujan'           => true,
                'rekomendasi_futsal' => 'Disarankan pilih lapangan futsal indoor beratap penuh.',
            ];
        }

        if ($hujan !== null && $hujan > 0.0) {
            return [
                'kategori'           => 'light_rain',
                'kondisi'            => 'Gerimis / Hujan Ringan',
                'is_hujan'           => true,
                'rekomendasi_futsal' => 'Lapangan indoor direkomendasikan; siapkan baju ganti.',
            ];
        }

        if ($suhu !== null && $suhu >= 32.0) {
            return [
                'kategori'           => 'hot',
                'kondisi'            => 'Cerah & Panas',
                'is_hujan'           => false,
                'rekomendasi_futsal' => 'Siapkan air minum ekstra; cocok main sore atau malam hari.',
            ];
        }

        return [
            'kategori'           => 'clear',
            'kondisi'            => 'Cerah / Berawan',
            'is_hujan'           => false,
            'rekomendasi_futsal' => 'Cuaca nyaman dan ideal untuk bermain futsal di Kota Medan.',
        ];
    }

    /**
     * Perform HTTP GET request via cURL or injected test client.
     *
     * @param list<string> $headers
     * @return array{status: int, body: string, error: string}
     */
    protected function httpGet(string $url, array $headers, int $timeout): array
    {
        if ($this->httpClient !== null) {
            $result = ($this->httpClient)($url, $headers, $timeout);
            return [
                'status' => (int) ($result['status'] ?? 0),
                'body'   => (string) ($result['body'] ?? ''),
                'error'  => (string) ($result['error'] ?? ''),
            ];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return [
                'status' => 0,
                'body'   => '',
                'error'  => 'Gagal menginisialisasi koneksi cURL.',
            ];
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        $body     = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return [
                'status' => 0,
                'body'   => '',
                'error'  => $error,
            ];
        }

        return [
            'status' => $httpCode,
            'body'   => (string) $body,
            'error'  => $error,
        ];
    }

    /**
     * Normalize a raw App B weather record and enrich with futsal classification.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeItem(array $row): array
    {
        $suhu  = isset($row['suhu']) && is_numeric($row['suhu']) ? (float) $row['suhu'] : null;
        $hujan = isset($row['hujan']) && is_numeric($row['hujan']) ? (float) $row['hujan'] : null;
        $waktu = isset($row['waktu']) && is_string($row['waktu']) && trim($row['waktu']) !== ''
            ? trim($row['waktu'])
            : null;

        return array_merge([
            'kota_id'   => (int) ($row['kota_id'] ?? 0),
            'nama'      => trim((string) ($row['nama'] ?? '')),
            'latitude'  => isset($row['latitude']) && is_numeric($row['latitude']) ? (float) $row['latitude'] : null,
            'longitude' => isset($row['longitude']) && is_numeric($row['longitude']) ? (float) $row['longitude'] : null,
            'suhu'      => $suhu,
            'hujan'     => $hujan,
            'waktu'     => $waktu,
        ], self::classifyWeather($suhu, $hujan));
    }

    /**
     * Compare two ISO-like timestamps descending (newest first, nulls last).
     */
    private static function compareTimestampDesc(?string $a, ?string $b): int
    {
        $aTime = $a !== null ? strtotime($a) : false;
        $bTime = $b !== null ? strtotime($b) : false;

        if ($aTime === false && $bTime === false) {
            return strcmp((string) ($b ?? ''), (string) ($a ?? ''));
        }
        if ($aTime === false) {
            return 1;
        }
        if ($bTime === false) {
            return -1;
        }

        return $bTime <=> $aTime;
    }
}
