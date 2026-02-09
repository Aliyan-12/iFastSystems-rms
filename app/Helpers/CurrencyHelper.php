<?php

namespace App\Helpers;

use App\Models\Currency;

class CurrencyHelper
{
    /**
     * Get the current currency symbol
     */
    public static function symbol(): string
    {
        $currency = Currency::getCurrent();
        return $currency ? $currency->symbol : '$';
    }

    /**
     * Get the current currency code
     */
    public static function code(): string
    {
        $currency = Currency::getCurrent();
        return $currency ? $currency->code : 'USD';
    }

    /**
     * Get the current currency name
     */
    public static function name(): string
    {
        $currency = Currency::getCurrent();
        return $currency ? $currency->name : 'US Dollar';
    }

    /**
     * Format amount with currency symbol
     */
    public static function format(float $amount, int $decimals = 2): string
    {
        return self::symbol() . number_format($amount, $decimals);
    }

    /**
     * Get the current currency object
     */
    public static function current(): ?Currency
    {
        return Currency::getCurrent();
    }

    /**
     * Get currency by country name
     */
    public static function getByCountryName(string $countryName): ?Currency
    {
        return Currency::getByCountryName($countryName);
    }

    /**
     * Set currency based on country
     */
    public static function setByCountry(string $countryName): ?Currency
    {
        $currency = self::getByCountryName($countryName);
        if ($currency) {
            Currency::setCurrent($currency->id);
            return $currency;
        }
        return null;
    }
}

