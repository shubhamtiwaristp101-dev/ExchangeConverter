<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Block;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use ShubhamCodes\ExchangeConverter\Model\Cache\StorefrontTags;

/** A layout marker without HTML also tags pages where the configurable footer link is hidden. */
class StorefrontCacheIdentity extends Template implements IdentityInterface
{
    /**
     * @inheritdoc
     */
    public function getIdentities(): array
    {
        $storeId = (int)$this->_storeManager->getStore()->getId();
        $tags = [StorefrontTags::FOOTER . $storeId];
        if ($this->getData('converter_page')) {
            $tags[] = StorefrontTags::PAGE . $storeId;
        }
        return $tags;
    }
}
