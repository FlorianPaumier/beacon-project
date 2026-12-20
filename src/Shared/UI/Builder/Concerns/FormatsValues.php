<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

/** @api */
trait FormatsValues
{
    abstract public function format(\Closure $format): static;

    /** @throws \InvalidArgumentException */
    public function number(int $precision = 0): static
    {
        if ($precision < 0 || $precision > 20) {
            throw new \InvalidArgumentException('Precision must be between 0 and 20.');
        }

        return $this->format(static function (mixed $value, ?string $locale = null) use ($precision): string {
            $formatter = new \NumberFormatter($locale ?? \Locale::getDefault(), \NumberFormatter::DECIMAL);
            $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, $precision);

            return is_numeric($value) ? (string) $formatter->format((float) $value) : '—';
        });
    }

    /** @throws \InvalidArgumentException */
    public function money(string $currency): static
    {
        if (!preg_match('/^[A-Z]{3}\z/', $currency)) {
            throw new \InvalidArgumentException('Use a three-letter currency code.');
        }

        return $this->format(static function (mixed $value, ?string $locale = null) use ($currency): string {
            $formatter = new \NumberFormatter($locale ?? \Locale::getDefault(), \NumberFormatter::CURRENCY);

            return is_numeric($value) ? strval($formatter->formatCurrency((float) $value, $currency)) : '—';
        });
    }

    public function date(int $date = \IntlDateFormatter::MEDIUM, int $time = \IntlDateFormatter::NONE): static
    {
        return $this->format(static function (mixed $value, ?string $locale = null) use ($date, $time): string {
            if ($value instanceof \DateTimeInterface) {
                $value = $value->getTimestamp();
            }
            if (!is_int($value) && !is_string($value)) {
                return '—';
            }
            $timestamp = is_int($value) ? $value : strtotime($value);
            if (false === $timestamp) {
                return '—';
            }
            $formatter = new \IntlDateFormatter($locale, $date, $time);

            return (string) $formatter->format($timestamp);
        });
    }
}
