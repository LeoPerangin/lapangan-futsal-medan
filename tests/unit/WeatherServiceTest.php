<?php

use App\Libraries\WeatherService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class WeatherServiceTest extends CIUnitTestCase
{
    public function testGetMedanSummarySelectsNewestKotaMedanAndNearbyRegions(): void
    {
        $samplePayload = [
            [
                'kota_id'   => 310,
                'nama'      => 'Medan',
                'latitude'  => 3.5952,
                'longitude' => 98.6722,
                'suhu'      => 26.8,
                'hujan'     => 0.1,
                'waktu'     => '2026-10-16T09:00',
            ],
            [
                'kota_id'   => 53,
                'nama'      => 'KOTA MEDAN',
                'latitude'  => 3.5952,
                'longitude' => 98.6722,
                'suhu'      => 29.5,
                'hujan'     => 0.0,
                'waktu'     => '2026-12-12T11:45',
            ],
            [
                'kota_id'   => 54,
                'nama'      => 'KOTA BINJAI',
                'latitude'  => 3.6001,
                'longitude' => 98.4854,
                'suhu'      => 26.8,
                'hujan'     => 0.25,
                'waktu'     => '2026-12-12T11:45',
            ],
            [
                'kota_id'   => 35,
                'nama'      => 'KABUPATEN DELI SERDANG',
                'latitude'  => 3.55,
                'longitude' => 98.8667,
                'suhu'      => 26.9,
                'hujan'     => 0.2,
                'waktu'     => '2026-12-12T11:45',
            ],
        ];

        $capturedHeaders = [];
        $service = new WeatherService(
            baseUrl: 'https://app-cuaca.wrldapp.xyz',
            apiKey: 'secret-test-key',
            timeout: 10,
            cacheTtl: 0,
            httpClient: static function (string $url, array $headers) use ($samplePayload, &$capturedHeaders): array {
                $capturedHeaders = $headers;
                return [
                    'status' => 200,
                    'body'   => json_encode($samplePayload),
                    'error'  => '',
                ];
            },
            useCache: false
        );

        $summary = $service->getMedanSummary(true);

        $this->assertContains('X-API-KEY: secret-test-key', $capturedHeaders);
        $this->assertSame('app-cuaca', $summary['source']);
        $this->assertFalse($summary['cached']);
        $this->assertNotNull($summary['medan']);
        $this->assertSame(53, $summary['medan']['kota_id']);
        $this->assertSame('KOTA MEDAN', $summary['medan']['nama']);
        $this->assertSame('clear', $summary['medan']['kategori']);
        $this->assertCount(2, $summary['nearby']);
        $this->assertSame('KOTA BINJAI', $summary['nearby'][0]['nama']);
        $this->assertSame('KABUPATEN DELI SERDANG', $summary['nearby'][1]['nama']);
    }

    public function testFindByFilterFiltersByQueryAndKotaId(): void
    {
        $samplePayload = [
            ['kota_id' => 53, 'nama' => 'KOTA MEDAN', 'suhu' => 28.0, 'hujan' => 0, 'waktu' => '2026-12-12T11:45'],
            ['kota_id' => 310, 'nama' => 'Medan', 'suhu' => 26.8, 'hujan' => 0.1, 'waktu' => '2026-10-16T09:00'],
            ['kota_id' => 54, 'nama' => 'KOTA BINJAI', 'suhu' => 27.1, 'hujan' => 0.2, 'waktu' => '2026-12-12T11:45'],
        ];

        $service = new WeatherService(
            baseUrl: 'https://app-cuaca.wrldapp.xyz',
            apiKey: 'secret-test-key',
            httpClient: static fn (): array => [
                'status' => 200,
                'body'   => json_encode($samplePayload),
                'error'  => '',
            ],
            useCache: false
        );

        $byQuery = $service->findByFilter('medan', null, true);
        $this->assertSame(2, $byQuery['total']);

        $byKotaId = $service->findByFilter('medan', 53, true);
        $this->assertSame(1, $byKotaId['total']);
        $this->assertSame(53, $byKotaId['items'][0]['kota_id']);
    }

    public function testClassifyWeatherCoversAllConditions(): void
    {
        $clear = WeatherService::classifyWeather(29.0, 0.0);
        $this->assertSame('clear', $clear['kategori']);
        $this->assertFalse($clear['is_hujan']);

        $hot = WeatherService::classifyWeather(33.2, 0.0);
        $this->assertSame('hot', $hot['kategori']);
        $this->assertFalse($hot['is_hujan']);

        $lightRain = WeatherService::classifyWeather(27.0, 0.5);
        $this->assertSame('light_rain', $lightRain['kategori']);
        $this->assertTrue($lightRain['is_hujan']);

        $heavyRain = WeatherService::classifyWeather(25.0, 3.4);
        $this->assertSame('heavy_rain', $heavyRain['kategori']);
        $this->assertTrue($heavyRain['is_hujan']);

        $unknown = WeatherService::classifyWeather(null, null);
        $this->assertSame('unknown', $unknown['kategori']);
        $this->assertFalse($unknown['is_hujan']);
    }

    public function testErrorHandlingNeverExposesApiKey(): void
    {
        $secret = 'super-secret-api123-token';

        $missingKeyService = new WeatherService(
            baseUrl: 'https://app-cuaca.wrldapp.xyz',
            apiKey: '',
            useCache: false
        );

        try {
            $missingKeyService->fetchAll(true);
            $this->fail('Expected RuntimeException for missing API key');
        } catch (RuntimeException $e) {
            $this->assertSame(500, $e->getCode());
            $this->assertStringNotContainsString($secret, $e->getMessage());
        }

        $unauthorizedService = new WeatherService(
            baseUrl: 'https://app-cuaca.wrldapp.xyz',
            apiKey: $secret,
            httpClient: static fn (): array => ['status' => 401, 'body' => '{"error":"unauthorized"}', 'error' => ''],
            useCache: false
        );

        try {
            $unauthorizedService->fetchAll(true);
            $this->fail('Expected RuntimeException for 401 response');
        } catch (RuntimeException $e) {
            $this->assertSame(502, $e->getCode());
            $this->assertStringNotContainsString($secret, $e->getMessage());
        }

        $upstreamErrorService = new WeatherService(
            baseUrl: 'https://app-cuaca.wrldapp.xyz',
            apiKey: $secret,
            httpClient: static fn (): array => ['status' => 500, 'body' => 'Server Error', 'error' => ''],
            useCache: false
        );

        try {
            $upstreamErrorService->fetchAll(true);
            $this->fail('Expected RuntimeException for 500 response');
        } catch (RuntimeException $e) {
            $this->assertSame(502, $e->getCode());
            $this->assertStringNotContainsString($secret, $e->getMessage());
        }
    }
}
