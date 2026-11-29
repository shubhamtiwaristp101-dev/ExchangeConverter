<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException;
use Psr\Log\LoggerInterface;
use ShubhamCodes\ExchangeConverter\Model\Config\CurrencyCode;

/** Read and normalize v2 responses before storing any provider data in Magento's cache. */
class FrankfurterClient
{
    private const ORIGIN = 'https://api.frankfurter.dev/v2/';

    /**
     * Initialize dependencies and immutable values.
     *
     * @param CurlFactory $clients
     * @param CacheInterface $cache
     * @param Json $json
     * @param ConverterConfig $settings
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CurlFactory $clients,
        private readonly CacheInterface $cache,
        private readonly Json $json,
        private readonly ConverterConfig $settings,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Indexed by code for allowlist checks without scanning the catalogue for each lookup.
     */
    public function currencies(): array
    {
        return $this->read('currencies?scope=all', 86400, function (array $rows): array {
            $currencies = [];
            foreach ($rows as $row) {
                $code = $row['iso_code'] ?? '';
                $name = $row['name'] ?? '';
                if (!is_string($code) || !preg_match(CurrencyCode::PATTERN, $code)
                    || !is_string($name) || $name === ''
                ) {
                    throw new \UnexpectedValueException('Invalid currency entry.');
                }
                $currencies[$code] = $name;
            }
            if (!$currencies) {
                throw new \UnexpectedValueException('Empty currency catalogue.');
            }
            ksort($currencies);
            return $currencies;
        });
    }

    /**
     * Load the most recent published rate for a validated pair.
     *
     * @param string $base
     * @param string $quote
     * @param string $source
     * @return array
     */
    public function latest(string $base, string $quote, string $source = ''): array
    {
        return $this->read(
            $this->sourcePrefix($source) . 'rate/' . $base . '/' . $quote,
            $this->settings->cacheSeconds(),
            fn (array $row): array => $this->observation($row, $base, $quote)
        );
    }

    /**
     * Missing publication days are deliberately omitted.
     *
     * @param string $base
     * @param string $quote
     * @param string $from
     * @param string $to
     * @param string $source
     * @return array
     */
    public function history(string $base, string $quote, string $from, string $to, string $source = ''): array
    {
        $query = http_build_query(['base' => $base, 'quotes' => $quote, 'from' => $from, 'to' => $to]);
        $path = $this->sourcePrefix($source) . 'rates?' . $query;
        return $this->read($path, $this->settings->cacheSeconds(), function (array $rows) use (
            $base,
            $quote,
            $from,
            $to
        ): array {
            $points = [];
            foreach ($rows as $row) {
                $point = $this->observation($row, $base, $quote);
                if ($point['date'] < $from || $point['date'] > $to) {
                    continue;
                }
                $points[$point['date']] = $point;
            }
            ksort($points);
            return array_values($points);
        });
    }

    /**
     * Fetch the currency symbol and the identifiers of institutions covering the currency.
     *
     * @param string $code
     * @return array
     */
    public function currencyProfile(string $code): array
    {
        return $this->read('currency/' . rawurlencode($code), 86400, function (array $row) use ($code): array {
            if (($row['iso_code'] ?? null) !== $code || !is_string($row['name'] ?? null)
                || !is_array($row['providers'] ?? null)
            ) {
                throw new \UnexpectedValueException('Invalid currency profile.');
            }
            return [
                'code' => $code,
                'name' => $row['name'],
                'symbol' => is_string($row['symbol'] ?? null) ? $row['symbol'] : '',
                'sources' => array_values(array_filter($row['providers'], 'is_string'))
            ];
        });
    }

    /**
     * Index provider names by their official keys for labels and request allowlisting.
     *
     * @return array
     */
    public function sources(): array
    {
        return $this->read('providers', 86400, function (array $rows): array {
            $sources = [];
            foreach ($rows as $row) {
                if (!is_string($row['key'] ?? null) || !preg_match('/^[A-Z0-9_-]{1,24}$/D', $row['key'])
                    || !is_string($row['name'] ?? null)
                ) {
                    throw new \UnexpectedValueException('Invalid rate source.');
                }
                $sources[$row['key']] = $row['name'];
            }
            asort($sources);
            return $sources;
        });
    }

    /**
     * Look up publication metadata for the institution selected by the buyer.
     *
     * @param string $source
     * @return array
     */
    public function sourceDetails(string $source): array
    {
        return $this->read('providers/' . rawurlencode($source), 86400, function (array $row) use ($source): array {
            if (($row['key'] ?? null) !== $source || !is_string($row['name'] ?? null)
                || !is_array($row['datasets'] ?? null)
            ) {
                throw new \UnexpectedValueException('Invalid publishing institution.');
            }
            return [
                'name' => $row['name'],
                'frequency' => is_string($row['frequency'] ?? null) ? $row['frequency'] : null,
                'type' => is_string($row['rate_type'] ?? null) ? $row['rate_type'] : null,
                'datasets' => count($row['datasets'])
            ];
        });
    }

    /**
     * Read the actual queryable date boundaries for this pair and optional rate source.
     *
     * @param string $base
     * @param string $quote
     * @param string $source
     * @return array
     */
    public function coverage(string $base, string $quote, string $source): array
    {
        $query = ['base' => $base, 'quotes' => $quote];
        if ($source !== '') {
            $query['providers'] = $source;
        }
        return $this->read('coverage?' . http_build_query($query), $this->settings->cacheSeconds(), function (
            array $row
        ) use (
            $base,
            $quote
        ): array {
            if (($row['base'] ?? null) !== $base || ($row['quotes'] ?? []) !== [$quote]) {
                throw new \UnexpectedValueException('Unexpected pair coverage.');
            }
            foreach (['start_date', 'end_date'] as $key) {
                if (!array_key_exists($key, $row) || ($row[$key] !== null
                    && (!is_string($row[$key]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $row[$key])))) {
                    throw new \UnexpectedValueException('Invalid coverage dates.');
                }
            }
            return [$row['start_date'], $row['end_date']];
        });
    }

    /**
     * Switch to provider-specific rate routes only for an allowlisted source.
     *
     * @param string $source
     * @return string
     */
    private function sourcePrefix(string $source): string
    {
        return $source === '' ? '' : 'providers/' . rawurlencode($source) . '/';
    }

    /**
     * Validate dates, pair direction and positive, finite rates.
     *
     * @param array $row
     * @param string $base
     * @param string $quote
     * @return array
     */
    private function observation(array $row, string $base, string $quote): array
    {
        $date = $row['date'] ?? '';
        $rate = $row['rate'] ?? null;
        $parsed = is_string($date) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if (($row['base'] ?? null) !== $base || ($row['quote'] ?? null) !== $quote
            || !$parsed || $parsed->format('Y-m-d') !== $date || !is_numeric($rate)
            || !is_finite((float)$rate) || (float)$rate <= 0
        ) {
            throw new \UnexpectedValueException('Invalid observation.');
        }
        return ['date' => $date, 'rate' => (float)$rate];
    }

    /**
     * Cache only normalized, successful responses from the fixed HTTPS origin.
     *
     * @param string $path
     * @param int $ttl
     * @param callable $normalize
     * @return array
     */
    private function read(string $path, int $ttl, callable $normalize): array
    {
        // Data is public and identical across stores. Include the TTL so store policies stay independent.
        $key = 'EXCHANGE_CONVERTER_V1_' . hash('sha256', $ttl . '|' . $path);
        $cached = $this->cache->load($key);
        if (is_string($cached)) {
            try {
                $data = $this->json->unserialize($cached);
            } catch (\InvalidArgumentException) {
                $data = null;
            }
            if (is_array($data)) {
                return $data;
            }
            $this->cache->remove($key);
        }
        try {
            $client = $this->clients->create();
            $client->setTimeout(6);
            $client->setOptions([CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_FOLLOWLOCATION => false]);
            $client->addHeader('Accept', 'application/json');
            // One quick retry handles a refused connection without doubling the cost of a full timeout.
            $started = hrtime(true);
            try {
                $client->get(self::ORIGIN . $path);
            } catch (\Exception $transportError) {
                if (hrtime(true) - $started >= 1500000000) {
                    throw $transportError;
                }
                $client->get(self::ORIGIN . $path);
            }
            $status = $client->getStatus();
            if ($status === 404) {
                throw new NoSuchEntityException(__('No published rate is available for this pair.'));
            }
            if ($status !== 200) {
                throw new \UnexpectedValueException('Provider HTTP status ' . $status);
            }
            $data = $normalize($this->json->unserialize($client->getBody()));
        } catch (NoSuchEntityException $exception) {
            throw $exception;
        } catch (\Exception | \TypeError $exception) {
            $this->logger->warning('Exchange Converter provider request failed.', ['exception' => $exception]);
            throw new RateProviderUnavailableException(
                __('Exchange rates are temporarily unavailable. Please try again.')
            );
        }
        $this->cache->save($this->json->serialize($data), $key, ['EXCHANGE_CONVERTER'], $ttl);
        return $data;
    }
}
