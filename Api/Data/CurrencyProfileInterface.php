<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Api\Data;

/**
 * Published exchange-rate metadata.
 *
 * @api
 */
interface CurrencyProfileInterface
{
    /**
     * Currency or asset code.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Published currency name.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Provider display symbol.
     *
     * @return string
     */
    public function getSymbol(): string;
}
