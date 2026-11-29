<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Data;

use ShubhamCodes\ExchangeConverter\Api\Data\RateSourceInterface;

/** Immutable provider data exposed by the exchange-rate service. */
class RateSource implements RateSourceInterface
{
    /**
     * Capture the published metadata for this response.
     *
     * @param string $key
     * @param string $name
     */
    public function __construct(
        private readonly string $key,
        private readonly string $name
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * @inheritdoc
     */
    public function getName(): string
    {
        return $this->name;
    }
}
