<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Api\Data;

/** Read-only currency returned by the market service. @api */
interface CurrencyInterface
{
    /**
     * Get the code.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Get the name.
     *
     * @return string
     */
    public function getName(): string;
}
