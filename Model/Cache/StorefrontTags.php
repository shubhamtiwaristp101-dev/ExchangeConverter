<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Cache;

use Magento\Framework\DataObject\IdentityInterface;

/** Magento uses these identities for both built-in page cache and Varnish purges. */
class StorefrontTags implements IdentityInterface
{
    public const PAGE = 'exchangeconverter_page_';
    public const FOOTER = 'exchangeconverter_footer_';

    /**
     * @param string[] $tags Tags for the store views affected by a configuration save.
     */
    public function __construct(private readonly array $tags)
    {
    }

    /**
     * @inheritdoc
     */
    public function getIdentities(): array
    {
        return $this->tags;
    }
}
