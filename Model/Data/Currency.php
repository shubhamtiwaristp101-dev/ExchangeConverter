<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Data;

use ShubhamCodes\ExchangeConverter\Api\Data\CurrencyInterface;

/** Immutable value object shared by both web APIs. */
class Currency implements CurrencyInterface
{
    /**
     * Initialize dependencies and immutable values.
     *
     * @param string $code
     * @param string $name
     */
    public function __construct(
        private readonly string $code,
        private readonly string $name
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
}
