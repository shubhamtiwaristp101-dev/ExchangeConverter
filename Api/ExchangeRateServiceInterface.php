<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Api;

use ShubhamCodes\ExchangeConverter\Api\Data\ExchangeRateInterface;
use ShubhamCodes\ExchangeConverter\Api\Data\PairDetailsInterface;

/** Public, read-only reference data for the current store view. @api */
interface ExchangeRateServiceInterface
{
    /**
     * List currencies and assets known to the provider, including retired codes.
     *
     * @throws \ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException
     * @return \ShubhamCodes\ExchangeConverter\Api\Data\CurrencyInterface[]
     */
    public function getCurrencies(): array;

    /**
     * Fetch the most recent published observation for a pair.
     *
     * @param string $base
     * @param string $quote
     * @param string $source Optional Frankfurter institution key.
     * @throws \ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException
     * @return \ShubhamCodes\ExchangeConverter\Api\Data\ExchangeRateInterface
     */
    public function getLatest(string $base, string $quote, string $source = ''): ExchangeRateInterface;

    /**
     * Return available observations in a UTC window ending today.
     *
     * @param string $base
     * @param string $quote
     * @param int $days
     * @param string $source Optional Frankfurter institution key.
     * @throws \ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException
     * @return \ShubhamCodes\ExchangeConverter\Api\Data\ExchangeRateInterface[]
     */
    public function getHistory(string $base, string $quote, int $days, string $source = ''): array;

    /**
     * Describe both currencies, pair coverage and the available publishing institutions.
     *
     * @param string $base
     * @param string $quote
     * @param string $source Optional Frankfurter institution key.
     * @throws \ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException
     * @return \ShubhamCodes\ExchangeConverter\Api\Data\PairDetailsInterface
     */
    public function getPairDetails(string $base, string $quote, string $source = ''): PairDetailsInterface;
}
