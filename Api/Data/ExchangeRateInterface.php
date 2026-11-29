<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Api\Data;

/** Read-only observation returned by the market service. @api */
interface ExchangeRateInterface
{
    /**
     * Get the base.
     *
     * @return string
     */
    public function getBase(): string;

    /**
     * Get the quote.
     *
     * @return string
     */
    public function getQuote(): string;

    /**
     * Get the date.
     *
     * @return string
     */
    public function getDate(): string;

    /**
     * Get the rate.
     *
     * @return float
     */
    public function getRate(): float;
}
