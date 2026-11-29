define([], function () {
    'use strict';

    // A decimal is an integer coefficient multiplied by 10 to the given exponent.
    function decimal(input) {
        const text = String(input);
        if (!Number.isFinite(Number(text)) || Number(text) < 0) return null;
        const match = /^([+-]?)(\d*\.?\d+|\d+\.)(?:e([+-]?\d+))?$/i.exec(text);
        if (!match) return null;
        const [integer, fraction = ''] = match[2].split('.');
        const coefficient = BigInt(integer + fraction);
        if (coefficient === 0n) return {coefficient: 0n, exponent: 0};
        const exponent = Number(match[3] || 0) - fraction.length;
        if (!Number.isSafeInteger(exponent) || match[1] === '-') return null;
        return {coefficient, exponent};
    }

    return function createAmountFormatter(locale) {
        const reference = new Intl.NumberFormat(locale, {maximumSignificantDigits: 8});
        const knownCodes = Intl.supportedValuesOf ? new Set(Intl.supportedValuesOf('currency')) : null;
        const currencies = new Map();

        return function formatAmount(amount, rate, code) {
            const left = decimal(amount), right = decimal(rate);
            if (!left || !right || right.coefficient === 0n) return null;
            const digits = String(left.coefficient * right.coefficient);
            const exponent = left.exponent + right.exponent;
            const product = digits + 'e' + exponent;
            if (!Number.isFinite(Number(product))) return null;

            // Keep the decimal string intact through Intl's final, locale-aware half-up rounding.
            if (digits !== '0' && Number(product) === 0) {
                // Intl cannot format exponents below the numeric range directly.
                const mantissa = digits[0] + '.' + digits.slice(1);
                return reference.format(mantissa) + 'e' + (exponent + digits.length - 1) + ' ' + code;
            }
            if (!/^[A-Z]{3}$/.test(code) || (knownCodes && !knownCodes.has(code))) {
                return reference.format(product) + ' ' + code;
            }
            if (!currencies.has(code)) {
                currencies.set(code, new Intl.NumberFormat(locale, {
                    style: 'currency', currency: code, currencyDisplay: 'code'
                }));
            }
            const currency = currencies.get(code);
            const rounded = currency.format(product);
            return digits !== '0' && rounded === currency.format(0) ?
                reference.format(product) + ' ' + code : rounded;
        };
    };
});
