<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Resolver;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Framework\Phrase;
use Magento\Framework\Reflection\DataObjectProcessor;
use ShubhamCodes\ExchangeConverter\Api\Data\PairDetailsInterface;
use ShubhamCodes\ExchangeConverter\Api\Data\CurrencyInterface;
use ShubhamCodes\ExchangeConverter\Api\Data\ExchangeRateInterface;
use ShubhamCodes\ExchangeConverter\Api\ExchangeRateServiceInterface;

use ShubhamCodes\ExchangeConverter\Exception\RateProviderUnavailableException;
use ShubhamCodes\ExchangeConverter\Model\Resolver\Exception\GraphQlRateUnavailableException;

/** Adapt service-contract DTOs to the schema without repeating provider or scope logic. */
class ExchangeRateResolver implements ResolverInterface
{
    /**
     * Initialize dependencies and immutable values.
     *
     * @param ExchangeRateServiceInterface $market
     * @param DataObjectProcessor $output
     */
    public function __construct(
        private readonly ExchangeRateServiceInterface $market,
        private readonly DataObjectProcessor $output
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null): array
    {
        try {
            $source = $args['source'] ?? '';
            return match ($field->getName()) {
                'exchangeConverterCurrencies' => array_map(
                    static fn (CurrencyInterface $item): array => [
                        'code' => $item->getCode(),
                        'name' => $item->getName()
                    ],
                    $this->market->getCurrencies()
                ),
                'exchangeConverterLatest' => $this->point(
                    $this->market->getLatest($args['base'], $args['quote'], $source)
                ),
                'exchangeConverterPairDetails' => $this->output->buildOutputDataArray(
                    $this->market->getPairDetails($args['base'], $args['quote'], $source),
                    PairDetailsInterface::class
                ),
                'exchangeConverterHistory' => array_map(
                    $this->point(...),
                    $this->market->getHistory($args['base'], $args['quote'], $args['days'], $source)
                )
            };
        } catch (RateProviderUnavailableException $exception) {
            throw new GraphQlRateUnavailableException(new Phrase($exception->getRawMessage()));
        } catch (InputException $exception) {
            throw new GraphQlInputException(new Phrase($exception->getRawMessage(), $exception->getParameters()));
        } catch (NoSuchEntityException $exception) {
            throw new GraphQlNoSuchEntityException(
                new Phrase($exception->getRawMessage(), $exception->getParameters())
            );
        }
    }

    /**
     * Map an observation to the public GraphQL fields.
     *
     * @param ExchangeRateInterface $item
     * @return array
     */
    private function point(ExchangeRateInterface $item): array
    {
        return [
            'base' => $item->getBase(),
            'quote' => $item->getQuote(),
            'date' => $item->getDate(),
            'rate' => $item->getRate()
        ];
    }
}
