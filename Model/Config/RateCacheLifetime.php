<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Config;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/** Enforce the same bounds on server-side saves as in the Admin form. */
class RateCacheLifetime extends Value
{
    /**
     * Validate the value before Magento writes scoped configuration.
     *
     * @return self
     */
    public function beforeSave(): self
    {
        $minutes = (string)$this->getValue();
        if (!ctype_digit($minutes) || (int)$minutes < 1 || (int)$minutes > 1440) {
            throw new LocalizedException(__('Enter a cache lifetime between 1 and 1,440 minutes.'));
        }
        return parent::beforeSave();
    }
}
