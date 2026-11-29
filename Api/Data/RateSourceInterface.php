<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Api\Data;

/**
 * Published exchange-rate metadata.
 *
 * @api
 */
interface RateSourceInterface
{
    /**
     * Provider key.
     *
     * @return string
     */
    public function getKey(): string;

    /**
     * Publishing institution.
     *
     * @return string
     */
    public function getName(): string;
}
