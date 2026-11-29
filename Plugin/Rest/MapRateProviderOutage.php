<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Plugin\Rest;

use Magento\Framework\Webapi\ErrorProcessor;
use Magento\Framework\Webapi\Exception as WebapiException;
use ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException;

/** Translate the module's outage at Magento's REST response boundary. */
class MapRateProviderOutage
{
    /**
     * Supply HTTP 503 only for a known exchange-provider outage.
     *
     * @param ErrorProcessor $subject
     * @param \Exception $exception
     * @return array|null
     */
    public function beforeMaskException(ErrorProcessor $subject, \Exception $exception): ?array
    {
        if ($exception instanceof RateProviderUnavailableException) {
            return [new WebapiException(__($exception->getRawMessage()), 0, 503)];
        }
        return null;
    }
}
