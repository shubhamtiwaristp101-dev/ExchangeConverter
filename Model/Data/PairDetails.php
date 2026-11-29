<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Model\Data;

use ShubhamCodes\ExchangeConverter\Api\Data\CurrencyProfileInterface;
use ShubhamCodes\ExchangeConverter\Api\Data\PairDetailsInterface;
use ShubhamCodes\ExchangeConverter\Api\Data\RateSourceInterface;

/** Immutable provider data exposed by the exchange-rate service. */
class PairDetails implements PairDetailsInterface
{
    /**
     * Capture the published metadata for this response.
     *
     * @param CurrencyProfileInterface $baseCurrency
     * @param CurrencyProfileInterface $quoteCurrency
     * @param string|null $startDate
     * @param string|null $endDate
     * @param RateSourceInterface[] $sources
     * @param string|null $sourceName
     * @param string|null $frequency
     * @param string|null $rateType
     * @param int|null $datasetCount
     */
    public function __construct(
        private readonly CurrencyProfileInterface $baseCurrency,
        private readonly CurrencyProfileInterface $quoteCurrency,
        private readonly ?string $startDate,
        private readonly ?string $endDate,
        private readonly array $sources,
        private readonly ?string $sourceName,
        private readonly ?string $frequency,
        private readonly ?string $rateType,
        private readonly ?int $datasetCount
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getBaseCurrency(): CurrencyProfileInterface
    {
        return $this->baseCurrency;
    }

    /**
     * @inheritdoc
     */
    public function getQuoteCurrency(): CurrencyProfileInterface
    {
        return $this->quoteCurrency;
    }

    /**
     * @inheritdoc
     */
    public function getStartDate(): ?string
    {
        return $this->startDate;
    }

    /**
     * @inheritdoc
     */
    public function getEndDate(): ?string
    {
        return $this->endDate;
    }

    /**
     * @inheritdoc
     */
    public function getSources(): array
    {
        return $this->sources;
    }

    /**
     * @inheritdoc
     */
    public function getSourceName(): ?string
    {
        return $this->sourceName;
    }

    /**
     * @inheritdoc
     */
    public function getFrequency(): ?string
    {
        return $this->frequency;
    }

    /**
     * @inheritdoc
     */
    public function getRateType(): ?string
    {
        return $this->rateType;
    }

    /**
     * @inheritdoc
     */
    public function getDatasetCount(): ?int
    {
        return $this->datasetCount;
    }
}
