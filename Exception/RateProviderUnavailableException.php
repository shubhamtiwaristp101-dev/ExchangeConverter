<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Exception;

use Magento\Framework\Exception\LocalizedException;

/** A temporary upstream failure surfaced to service-contract consumers. */
class RateProviderUnavailableException extends LocalizedException
{
}
