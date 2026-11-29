<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/** Resolve settings against the storefront or API request's store view. */
class ConverterConfig
{
    private const PREFIX = 'exchangeconverter/display/';

    /**
     * Initialize dependencies and immutable values.
     *
     * @param ScopeConfigInterface $config
     */
    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    /**
     * Check whether this store exposes the converter.
     *
     * @return bool
     */
    public function enabled(): bool
    {
        return $this->config->isSetFlag(self::PREFIX . 'enabled', ScopeInterface::SCOPE_STORE);
    }

    /**
     * Return the preferred source currency.
     *
     * @return string
     */
    public function base(): string
    {
        return strtoupper(trim($this->value('base')));
    }

    /**
     * Return the preferred destination currency.
     *
     * @return string
     */
    public function quote(): string
    {
        return strtoupper(trim($this->value('quote')));
    }

    /**
     * Bound the lifetime even when configuration is imported through the CLI.
     *
     * @return int
     */
    public function cacheSeconds(): int
    {
        return max(1, min(1440, (int)$this->value('ttl'))) * 60;
    }

    /**
     * Read a store-scoped display setting.
     *
     * @param string $key
     * @return string
     */
    private function value(string $key): string
    {
        return (string)$this->config->getValue(self::PREFIX . $key, ScopeInterface::SCOPE_STORE);
    }
}
