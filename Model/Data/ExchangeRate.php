<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Data;

use ShubhamCodes\ExchangeConverter\Api\Data\ExchangeRateInterface;

/** Immutable value object shared by both web APIs. */
class ExchangeRate implements ExchangeRateInterface
{
    /**
     * Initialize dependencies and immutable values.
     *
     * @param string $base
     * @param string $quote
     * @param string $date
     * @param float $rate
     */
    public function __construct(
        private readonly string $base,
        private readonly string $quote,
        private readonly string $date,
        private readonly float $rate
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getBase(): string
    {
        return $this->base;
    }

    /**
     * @inheritdoc
     */
    public function getQuote(): string
    {
        return $this->quote;
    }

    /**
     * @inheritdoc
     */
    public function getDate(): string
    {
        return $this->date;
    }

    /**
     * @inheritdoc
     */
    public function getRate(): float
    {
        return $this->rate;
    }
}
