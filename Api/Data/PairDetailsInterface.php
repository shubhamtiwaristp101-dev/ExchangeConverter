<?php
declare(strict_types=1);

namespace ShubhamCodes\ExchangeConverter\Api\Data;

/**
 * Published exchange-rate metadata.
 *
 * @api
 */
interface PairDetailsInterface
{
    /**
     * Base currency profile.
     *
     * @return \ShubhamCodes\ExchangeConverter\Api\Data\CurrencyProfileInterface
     */
    public function getBaseCurrency(): CurrencyProfileInterface;

    /**
     * Quote currency profile.
     *
     * @return \ShubhamCodes\ExchangeConverter\Api\Data\CurrencyProfileInterface
     */
    public function getQuoteCurrency(): CurrencyProfileInterface;

    /**
     * First available pair observation.
     *
     * @return string|null
     */
    public function getStartDate(): ?string;

    /**
     * Last available pair observation.
     *
     * @return string|null
     */
    public function getEndDate(): ?string;

    /**
     * Institutions covering both currencies.
     *
     * @return \ShubhamCodes\ExchangeConverter\Api\Data\RateSourceInterface[]
     */
    public function getSources(): array;

    /**
     * Selected institution.
     *
     * @return string|null
     */
    public function getSourceName(): ?string;

    /**
     * Publication frequency.
     *
     * @return string|null
     */
    public function getFrequency(): ?string;

    /**
     * Type of published rate.
     *
     * @return string|null
     */
    public function getRateType(): ?string;

    /**
     * Number of datasets supplied by the selected institution.
     *
     * @return int|null
     */
    public function getDatasetCount(): ?int;
}
