<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Config;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/** Validate syntax offline so saving store settings never requires the provider. */
class CurrencyCode extends Value
{
    public const PATTERN = '/^[A-Z0-9]{2,12}$/D';

    /**
     * Validate the value before Magento writes scoped configuration.
     *
     * @return self
     */
    public function beforeSave(): self
    {
        $code = strtoupper(trim((string)$this->getValue()));
        if (!preg_match(self::PATTERN, $code)) {
            throw new LocalizedException(__('Enter a currency code of 2 to 12 letters or digits.'));
        }
        $this->setValue($code);
        return parent::beforeSave();
    }
}
