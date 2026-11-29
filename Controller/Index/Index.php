<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Result\PageFactory;
use ShubhamCodes\ExchangeConverter\Model\ConverterConfig;

/** The converter is a public GET page. Store configuration also gates its web APIs. */
class Index implements HttpGetActionInterface
{
    /**
     * Initialize dependencies and immutable values.
     *
     * @param ConverterConfig $settings
     * @param PageFactory $pages
     * @param DesignInterface $design
     * @param ForwardFactory $forwards
     */
    public function __construct(
        private readonly ConverterConfig $settings,
        private readonly PageFactory $pages,
        private readonly DesignInterface $design,
        private readonly ForwardFactory $forwards
    ) {
    }

    /**
     * Render the converter or forward to the store’s no-route action.
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        if (!$this->settings->enabled()) {
            return $this->forwards->create()->forward('noroute');
        }
        // Set the design for this request before Magento resolves layout and static assets.
        $this->design->setDesignTheme('Magento/luma');
        $page = $this->pages->create();
        $page->getConfig()->getTitle()->set(__('Exchange Converter'));
        return $page;
    }
}
