<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Data;

use ShubhamCodes\ExchangeConverter\Api\Data\CurrencyProfileInterface;

/** Immutable provider data exposed by the exchange-rate service. */
class CurrencyProfile implements CurrencyProfileInterface
{
    /**
     * Capture the published metadata for this response.
     *
     * @param string $code
     * @param string $name
     * @param string $symbol
     */
    public function __construct(
        private readonly string $code,
        private readonly string $name,
        private readonly string $symbol
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritdoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritdoc
     */
    public function getSymbol(): string
    {
        return $this->symbol;
    }
}
