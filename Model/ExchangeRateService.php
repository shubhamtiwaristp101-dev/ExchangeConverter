<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use ShubhamCodes\ExchangeConverter\Api\Data\ExchangeRateInterface;
use ShubhamCodes\ExchangeConverter\Api\Data\PairDetailsInterface;
use ShubhamCodes\ExchangeConverter\Api\ExchangeRateServiceInterface;
use ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException;
use ShubhamCodes\ExchangeConverter\Model\Config\CurrencyCode;
use ShubhamCodes\ExchangeConverter\Model\Data\Currency;
use ShubhamCodes\ExchangeConverter\Model\Data\CurrencyProfile;
use ShubhamCodes\ExchangeConverter\Model\Data\PairDetails;
use ShubhamCodes\ExchangeConverter\Model\Data\RateSource;
use ShubhamCodes\ExchangeConverter\Model\Data\ExchangeRate;

/** Shared validation, feature gating and identity rates for the public APIs. */
class ExchangeRateService implements ExchangeRateServiceInterface
{
    /**
     * Initialize dependencies and immutable values.
     *
     * @param ConverterConfig $settings
     * @param FrankfurterClient $provider
     * @param DateTime $clock
     */
    public function __construct(
        private readonly ConverterConfig $settings,
        private readonly FrankfurterClient $provider,
        private readonly DateTime $clock
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getCurrencies(): array
    {
        $this->assertEnabled();
        $list = [];
        foreach ($this->provider->currencies() as $code => $name) {
            $list[] = new Currency($code, $name);
        }
        return $list;
    }

    /**
     * @inheritdoc
     */
    public function getLatest(string $base, string $quote, string $source = ''): ExchangeRateInterface
    {
        [$base, $quote] = $this->pair($base, $quote);
        $source = $this->sourceKey($source);
        if ($base === $quote) {
            return new ExchangeRate($base, $quote, $this->clock->gmtDate('Y-m-d'), 1.0);
        }
        $point = $this->provider->latest($base, $quote, $source);
        return new ExchangeRate($base, $quote, $point['date'], $point['rate']);
    }

    /**
     * @inheritdoc
     */
    public function getHistory(string $base, string $quote, int $days, string $source = ''): array
    {
        $this->assertEnabled();
        if (!in_array($days, [7, 30, 90], true)) {
            throw new InputException(__('Choose a history period of 7, 30 or 90 days.'));
        }
        [$base, $quote] = $this->pair($base, $quote);
        $source = $this->sourceKey($source);
        $end = new \DateTimeImmutable($this->clock->gmtDate('Y-m-d'), new \DateTimeZone('UTC'));
        $start = $end->modify('-' . ($days - 1) . ' days');
        $points = [];
        if ($base === $quote) {
            for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
                $points[] = new ExchangeRate($base, $quote, $day->format('Y-m-d'), 1.0);
            }
            return $points;
        }
        $history = $this->provider->history($base, $quote, $start->format('Y-m-d'), $end->format('Y-m-d'), $source);
        foreach ($history as $row) {
            $points[] = new ExchangeRate($base, $quote, $row['date'], $row['rate']);
        }
        return $points;
    }

    /**
     * @inheritdoc
     */
    public function getPairDetails(string $base, string $quote, string $source = ''): PairDetailsInterface
    {
        [$base, $quote] = $this->pair($base, $quote);
        $source = $this->sourceKey($source);
        $from = $this->provider->currencyProfile($base);
        $to = $base === $quote ? $from : $this->provider->currencyProfile($quote);
        $sources = [];
        $dates = [null, null];
        if ($base !== $quote) {
            $common = array_flip(array_intersect($from['sources'], $to['sources']));
            foreach (array_intersect_key($this->provider->sources(), $common) as $key => $name) {
                $sources[] = new RateSource($key, $name);
            }
            try {
                $dates = $this->provider->coverage($base, $quote, $source);
            } catch (RateProviderUnavailableException | NoSuchEntityException) {
                // Coverage is optional. Keep both currency profiles and the available rate sources.
                $dates = [null, null];
            }
        }
        $details = $source === '' ? [] : $this->provider->sourceDetails($source);
        return new PairDetails(
            new CurrencyProfile($base, $from['name'], $from['symbol']),
            new CurrencyProfile($quote, $to['name'], $to['symbol']),
            $dates[0],
            $dates[1],
            $sources,
            $details['name'] ?? null,
            $details['frequency'] ?? null,
            $details['type'] ?? null,
            $details['datasets'] ?? null
        );
    }

    /**
     * Resolve an optional institution key before constructing an upstream route.
     *
     * @param string $source
     * @return string
     */
    private function sourceKey(string $source): string
    {
        $key = strtoupper(trim($source));
        if ($key !== '' && (!preg_match('/^[A-Z0-9_-]{1,24}$/D', $key) || !isset($this->provider->sources()[$key]))) {
            throw new InputException(__('Choose a rate source from the available list.'));
        }
        return $key;
    }

    /**
     * Normalize and allowlist both codes against the provider catalogue.
     *
     * @param string $base
     * @param string $quote
     * @return array
     */
    private function pair(string $base, string $quote): array
    {
        $this->assertEnabled();
        $base = strtoupper(trim($base));
        $quote = strtoupper(trim($quote));
        if (!preg_match(CurrencyCode::PATTERN, $base) || !preg_match(CurrencyCode::PATTERN, $quote)) {
            throw new InputException(__('Enter valid currency codes.'));
        }
        $codes = $this->provider->currencies();
        if (!isset($codes[$base], $codes[$quote])) {
            throw new InputException(__('Choose currencies from the available list.'));
        }
        return [$base, $quote];
    }

    /**
     * Apply the feature gate before any external request.
     */
    private function assertEnabled(): void
    {
        if (!$this->settings->enabled()) {
            throw new NoSuchEntityException(__('The currency converter is unavailable for this store.'));
        }
    }
}
