<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Test\Unit;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\TestCase;
use ShubhamCodes\ExchangeConverter\Model\FrankfurterClient;
use ShubhamCodes\ExchangeConverter\Model\ExchangeRateService;
use ShubhamCodes\ExchangeConverter\Model\ConverterConfig;

/** Exercise business rules independently of HTTP, system time and a Magento database. */
class ExchangeRateServiceTest extends TestCase
{
    /**
     * Build a market with a fixed clock and isolated configuration.
     *
     * @param FrankfurterClient $provider
     * @param bool $enabled
     * @return ExchangeRateService
     */
    private function market(FrankfurterClient $provider, bool $enabled = true): ExchangeRateService
    {
        $settings = $this->createStub(ConverterConfig::class);
        $settings->method('enabled')->willReturn($enabled);
        $clock = $this->createStub(DateTime::class);
        $clock->method('gmtDate')->willReturn('2024-03-01');
        return new ExchangeRateService($settings, $provider, $clock);
    }

    /**
     * Verify disabled store does not call provider.
     */
    public function testDisabledStoreDoesNotCallProvider(): void
    {
        $provider = $this->createMock(FrankfurterClient::class);
        $provider->expects(self::never())->method('currencies');
        $this->expectException(NoSuchEntityException::class);
        $this->market($provider, false)->getCurrencies();
    }

    /**
     * Verify code validation precedes http.
     */
    public function testCodeValidationPrecedesHttp(): void
    {
        $provider = $this->createMock(FrankfurterClient::class);
        $provider->expects(self::never())->method('currencies');
        $this->expectException(InputException::class);
        $this->market($provider)->getLatest('EU R', 'USD');
    }

    /**
     * Verify unknown code rejected even for identity.
     */
    public function testUnknownCodeRejectedEvenForIdentity(): void
    {
        $provider = $this->createStub(FrankfurterClient::class);
        $provider->method('currencies')->willReturn(['EUR' => 'Euro']);
        $this->expectException(InputException::class);
        $this->market($provider)->getLatest('ZZZ', 'ZZZ');
    }

    /**
     * Verify period is bounded.
     */
    public function testPeriodIsBounded(): void
    {
        $provider = $this->createMock(FrankfurterClient::class);
        $provider->expects(self::never())->method('history');
        $this->expectException(InputException::class);
        $this->market($provider)->getHistory('EUR', 'USD', 365);
    }

    /**
     * Verify identity history includes leap day.
     */
    public function testIdentityHistoryIncludesLeapDay(): void
    {
        $provider = $this->createMock(FrankfurterClient::class);
        $provider->method('currencies')->willReturn(['EUR' => 'Euro']);
        $provider->expects(self::never())->method('history');
        $provider->expects(self::never())->method('latest');
        $market = $this->market($provider);
        self::assertSame(1.0, $market->getLatest('eur', 'EUR')->getRate());
        $points = $market->getHistory(' EUR ', 'eur', 7);
        self::assertCount(7, $points);
        self::assertSame('2024-02-24', $points[0]->getDate());
        self::assertSame('2024-02-29', $points[5]->getDate());
        self::assertSame('2024-03-01', $points[6]->getDate());
        self::assertSame(1.0, $points[0]->getRate());
    }

    /**
     * Verify latest uses actual publication date and long codes.
     */
    public function testLatestUsesActualPublicationDateAndLongCodes(): void
    {
        $provider = $this->createMock(FrankfurterClient::class);
        $provider->method('currencies')->willReturn(['USDC' => 'USD Coin', 'EUR' => 'Euro']);
        $provider->expects(self::once())->method('latest')->with('USDC', 'EUR')
            ->willReturn(['date' => '2024-02-28', 'rate' => 0.92]);
        $point = $this->market($provider)->getLatest('usdc', 'eur');
        self::assertSame('2024-02-28', $point->getDate());
        self::assertSame(0.92, $point->getRate());
    }

    /**
     * Verify sparse history preserves missing days.
     */
    public function testSparseHistoryPreservesMissingDays(): void
    {
        $provider = $this->createMock(FrankfurterClient::class);
        $provider->method('currencies')->willReturn(['EUR' => 'Euro', 'USD' => 'Dollar']);
        $provider->expects(self::once())->method('history')->with('EUR', 'USD', '2024-02-24', '2024-03-01')
            ->willReturn([['date' => '2024-02-26', 'rate' => 1.08]]);
        $points = $this->market($provider)->getHistory('EUR', 'USD', 7);
        self::assertCount(1, $points);
        self::assertSame('USD', $points[0]->getQuote());
    }

    /**
     * Reject a source outside the provider directory before requesting a rate.
     */
    public function testRejectsUnknownRateSource(): void
    {
        $provider = $this->createMock(FrankfurterClient::class);
        $provider->method('currencies')->willReturn(['EUR' => 'Euro', 'USD' => 'Dollar']);
        $provider->method('sources')->willReturn(['ECB' => 'European Central Bank']);
        $provider->expects(self::never())->method('latest');
        $this->expectException(InputException::class);
        $this->market($provider)->getLatest('EUR', 'USD', 'UNKNOWN');
    }

    /**
     * List only common institutions and return the selected source's coverage and metadata.
     */
    public function testPairDetailsUseCommonSources(): void
    {
        $provider = $this->createMock(FrankfurterClient::class);
        $provider->method('currencies')->willReturn(['EUR' => 'Euro', 'USD' => 'Dollar']);
        $provider->method('currencyProfile')->willReturnMap([
            ['EUR', ['name' => 'Euro', 'symbol' => '€', 'sources' => ['ECB', 'ONE']]],
            ['USD', ['name' => 'Dollar', 'symbol' => '$', 'sources' => ['ECB', 'TWO']]]
        ]);
        $provider->method('sources')->willReturn(['ECB' => 'European Central Bank', 'ONE' => 'First']);
        $provider->expects(self::once())->method('coverage')->with('EUR', 'USD', 'ECB')
            ->willReturn(['1999-01-04', '2024-03-01']);
        $provider->expects(self::once())->method('sourceDetails')->with('ECB')
            ->willReturn([
                'name' => 'European Central Bank', 'frequency' => 'daily', 'type' => 'reference', 'datasets' => 1
            ]);
        $metadata = $this->market($provider)->getPairDetails('eur', 'usd', 'ecb');
        self::assertSame('€', $metadata->getBaseCurrency()->getSymbol());
        self::assertSame('1999-01-04', $metadata->getStartDate());
        self::assertCount(1, $metadata->getSources());
        self::assertSame('ECB', $metadata->getSources()[0]->getKey());
        self::assertSame('European Central Bank', $metadata->getSourceName());
    }
}
