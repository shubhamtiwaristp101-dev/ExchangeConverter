<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\ViewModel;

use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use ShubhamCodes\ExchangeConverter\Model\ConverterConfig;

/** Only public presentation settings cross the browser boundary. */
class CurrencyConverter implements ArgumentInterface
{
    /**
     * Initialize dependencies and immutable values.
     *
     * @param ConverterConfig $settings
     * @param StoreManagerInterface $stores
     * @param Json $json
     */
    public function __construct(
        private readonly ConverterConfig $settings,
        private readonly StoreManagerInterface $stores,
        private readonly Json $json
    ) {
    }

    /**
     * Serialize store-scoped endpoint, defaults and translated client messages.
     *
     * @return string
     */
    public function options(): string
    {
        $store = $this->stores->getStore();
        return $this->json->serialize([
            'api' => $store->getBaseUrl(UrlInterface::URL_TYPE_DIRECT_LINK) . 'rest/' . $store->getCode()
                . '/V1/exchange-converter/',
            'base' => $this->settings->base(),
            'quote' => $this->settings->quote(),
            'rateUnit' => (string)__('%1 per 1 %2'),
            'periodComparison' => (string)__('First to last published rate'),
            'onePoint' => (string)__('Only one rate available'),
            'changesHelp' => (string)__('Each bar compares two consecutive rates. Above zero, 1 %1 bought more %2. Below zero, it bought less.'),
            'distributionHelp' => (string)__('Each of the %1 rates counts once. Longer bars mean the rate fell in that range more often.'),
            'changesTitle' => (string)__('Change since previous publication'),
            'needTwo' => (string)__('Two published rates are needed to measure a change.'),
            'flatRate' => (string)__('The rate held at %1 throughout this period.'),
            'singleRate' => (string)__('One observation in this period: %1.'),
            'rangeTitle' => (string)__('Observations by rate range'),
            'recentRange' => (string)__('Latest in period'),
            'rangeFromTo' => (string)__('%1 to %2'),
            'biggestMove' => (string)__('Largest move: %1 on %2.'),
            'loading' => (string)__('Loading…'),
            'unavailable' => (string)__('Rates could not be loaded. Please try again.'),
            'missing' => (string)__('No published rate for this pair. Choose another currency or rate source.'),
            'empty' => (string)__('No observations in this period. Choose another period, currency or rate source.'),
            'invalid' => (string)__('Enter a valid, non-negative amount.'),
            'published' => (string)__('Published %1'),
            'identity' => (string)__('Same currency · %1'),
            'blend' => (string)__('Frankfurter blended rate'),
            'blendNote' => (string)__('Choose an institution to see its own rate and history.'),
            'noDates' => (string)__('Historical coverage dates are unavailable for this selection.'),
            'sameNote' => (string)__('A currency exchanged for itself always has a rate of one.'),
            'datasets' => (string)__('%1 datasets'),
            'metadataError' => (string)__('Currency details could not be loaded. Please try again.'),
            'oneObservation' => (string)__('%1 · 1 observation'),
            'observations' => (string)__('%1 · %2 observations'),
            'tableRate' => (string)__('%1 per %2'),
            'days' => (string)__('Last %1 days')
        ]);
    }
}
