<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Test\Unit;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use ShubhamCodes\ExchangeConverter\Model\FrankfurterClient;
use ShubhamCodes\ExchangeConverter\Model\ConverterConfig;

/** Provider contract and failure handling with a deterministic transport. */
class FrankfurterClientTest extends TestCase
{
    /**
     * Build a provider with a controlled transport and cache.
     *
     * @param CurlFactory $clients
     * @param CacheInterface $cache
     * @return FrankfurterClient
     */
    private function provider(CurlFactory $clients, CacheInterface $cache): FrankfurterClient
    {
        $settings = $this->createStub(ConverterConfig::class);
        $settings->method('cacheSeconds')->willReturn(600);
        return new FrankfurterClient($clients, $cache, new Json(), $settings, new NullLogger());
    }

    /**
     * Return a factory serving the supplied HTTP status and body.
     *
     * @param int $status
     * @param string $body
     * @return CurlFactory
     */
    private function clients(int $status, string $body): CurlFactory
    {
        $http = $this->createStub(Curl::class);
        $http->method('getStatus')->willReturn($status);
        $http->method('getBody')->willReturn($body);
        $factory = $this->createStub(CurlFactory::class);
        $factory->method('create')->willReturn($http);
        return $factory;
    }

    /**
     * Verify cache hit skips http.
     */
    public function testCacheHitSkipsHttp(): void
    {
        $clients = $this->createMock(CurlFactory::class);
        $clients->expects(self::never())->method('create');
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturn('{"EUR":"Euro"}');
        self::assertSame(['EUR' => 'Euro'], $this->provider($clients, $cache)->currencies());
    }

    /**
     * Repair one corrupt entry, then serve the next identical lookup from the repaired cache.
     */
    public function testCorruptCacheEntryIsRefilledOnce(): void
    {
        $key = 'EXCHANGE_CONVERTER_V1_' . hash('sha256', '600|rate/EUR/USD');
        $stored = '{broken';
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::exactly(2))->method('load')->with($key)->willReturnCallback(
            static function () use (&$stored) {
                return $stored;
            }
        );
        $cache->expects(self::once())->method('remove')->with($key);
        $cache->expects(self::once())->method('save')->willReturnCallback(
            static function ($data, $identifier) use (&$stored, $key) {
                self::assertSame($key, $identifier);
                $stored = $data;
                return true;
            }
        );
        $http = $this->createMock(Curl::class);
        $http->expects(self::once())->method('get')->with('https://api.frankfurter.dev/v2/rate/EUR/USD');
        $http->method('getStatus')->willReturn(200);
        $http->method('getBody')->willReturn('{"base":"EUR","quote":"USD","date":"2024-03-01","rate":1.15}');
        $factory = $this->createStub(CurlFactory::class);
        $factory->method('create')->willReturn($http);
        $client = $this->provider($factory, $cache);
        $expected = ['date' => '2024-03-01', 'rate' => 1.15];
        self::assertSame($expected, $client->latest('EUR', 'USD'));
        self::assertSame($expected, $client->latest('EUR', 'USD'));
    }

    /**
     * Verify that an immediately refused connection is retried once on the same safe URL.
     */
    public function testRecoversFromBriefConnectionFailure(): void
    {
        $http = $this->createMock(Curl::class);
        $attempts = 0;
        $http->expects(self::exactly(2))->method('get')->with('https://api.frankfurter.dev/v2/rate/EUR/USD')
            ->willReturnCallback(static function () use (&$attempts): void {
                if (++$attempts === 1) {
                    throw new \RuntimeException('Connection refused.');
                }
            });
        $http->method('getStatus')->willReturn(200);
        $http->method('getBody')->willReturn('{"base":"EUR","quote":"USD","date":"2026-11-27","rate":1.09}');
        $factory = $this->createStub(CurlFactory::class);
        $factory->method('create')->willReturn($http);
        $point = $this->provider($factory, $this->createStub(CacheInterface::class))->latest('EUR', 'USD');
        self::assertSame(1.09, $point['rate']);
    }

    /**
     * Verify historical rows are sorted and filtered before caching.
     */
    public function testHistoricalRowsAreSortedAndFilteredBeforeCaching(): void
    {
        $row = ['base' => 'EUR', 'quote' => 'USD', 'rate' => 1.07];
        $rows = array_map(static fn ($date) => $row + ['date' => $date], ['2024-03-01', '2024-03-03', '2024-02-29']);
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())->method('save')->with(
            self::callback('is_string'),
            self::stringStartsWith('EXCHANGE_CONVERTER_'),
            ['EXCHANGE_CONVERTER'],
            600
        );
        $provider = $this->provider($this->clients(200, json_encode($rows)), $cache);
        $points = $provider->history('EUR', 'USD', '2024-02-29', '2024-03-01');
        self::assertSame(['2024-02-29', '2024-03-01'], array_column($points, 'date'));
    }

    /**
     * Verify invalid provider observation is never cached.
     */
    public function testInvalidProviderObservationIsNeverCached(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::never())->method('save');
        $clients = $this->clients(200, '{"base":"EUR","quote":"USD","date":"2024-02-31","rate":1.2}');
        $this->expectException(RateProviderUnavailableException::class);
        $this->provider($clients, $cache)->latest('EUR', 'USD');
    }

    /**
     * Verify provider outage is masked.
     */
    public function testProviderOutageIsMasked(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::never())->method('save');
        $this->expectExceptionMessage('Exchange rates are temporarily unavailable.');
        $this->provider($this->clients(502, 'internal error'), $cache)->currencies();
    }

    /**
     * Verify unpublished pair is reported.
     */
    public function testUnpublishedPairIsReported(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->provider($this->clients(404, '{}'), $this->createStub(CacheInterface::class))->latest('DEM', 'EUR');
    }
}
