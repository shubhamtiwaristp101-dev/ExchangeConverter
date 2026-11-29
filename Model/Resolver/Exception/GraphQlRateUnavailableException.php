<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Resolver\Exception;

use GraphQL\Error\ClientAware;
use GraphQL\Error\ProvidesExtensions;
use Magento\Framework\Exception\LocalizedException;

/** Exposes a stable category and the sanitized provider-unavailable message. */
class GraphQlRateUnavailableException extends LocalizedException implements ClientAware, ProvidesExtensions
{
    /**
     * @inheritdoc
     */
    public function isClientSafe(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     */
    public function getExtensions(): array
    {
        return ['category' => 'exchange-rate-unavailable'];
    }
}
