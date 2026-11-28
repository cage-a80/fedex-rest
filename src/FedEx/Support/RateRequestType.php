<?php

namespace CageA80\FedEx\Support;

/**
 * Class RateRequestType
 *
 * Indicate the type of rates to be returned
 *
 * @package FedEx\Support
 */
class RateRequestType
{
    /**
     * Returns FedEx published list rates in addition to account-specific rates (if applicable).
     */
    public const string LIST = 'LIST';

    /**
     * Returns rates in the preferred currency specified in the element preferredCurrency.
     */
    public const string INCENTIVE = 'INCENTIVE';

    /**
     * Returns account specific rates (Default).
     */
    public const string ACCOUNT = 'ACCOUNT';

    /**
     * This is one-time discount for incentivising the customer.
     */
    public const string PREFERRED = 'PREFERRED';
}
