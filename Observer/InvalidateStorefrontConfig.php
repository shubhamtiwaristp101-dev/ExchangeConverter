<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Observer;

use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;
use ShubhamCodes\ExchangeConverter\Model\Cache\StorefrontTags;
use ShubhamCodes\ExchangeConverter\Model\Cache\StorefrontTagsFactory;

/** Invalidate HTML in the saved scope, including views inheriting website or default settings. */
class InvalidateStorefrontConfig implements ObserverInterface
{
    /**
     * @param StoreManagerInterface $stores
     * @param ManagerInterface $events
     * @param StorefrontTagsFactory $identities
     */
    public function __construct(
        private readonly StoreManagerInterface $stores,
        private readonly ManagerInterface $events,
        private readonly StorefrontTagsFactory $identities
    ) {
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $paths = (array)$event->getData('changed_paths');
        $prefix = StorefrontTags::PAGE;
        if (in_array('exchangeconverter/display/enabled', $paths, true)) {
            $prefix = StorefrontTags::FOOTER;
        } elseif (!array_intersect(['exchangeconverter/display/base', 'exchangeconverter/display/quote'], $paths)) {
            return;
        }
        $store = $event->getData('store');
        $website = $event->getData('website');
        if ($store) {
            $ids = [$this->stores->getStore($store)->getId()];
        } elseif ($website) {
            $ids = $this->stores->getWebsite($website)->getStoreIds();
        } else {
            $ids = array_keys($this->stores->getStores());
        }
        $tags = array_map(static fn ($id): string => $prefix . $id, $ids);
        $this->events->dispatch('clean_cache_by_tags', ['object' => $this->identities->create(['tags' => $tags])]);
    }
}
