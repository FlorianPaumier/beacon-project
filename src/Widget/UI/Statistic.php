<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Widget\UI;

/** @api */
final readonly class Statistic
{
    /**
     * @param list<int|float> $history
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public int|float|null $value,
        public int|float|null $previous = null,
        public ?string $period = null,
        public ?string $unit = null,
        public ?string $currency = null,
        public array $history = [],
        public ?string $page = null
    ) {
        if (null !== $currency && !preg_match('/^[A-Z]{3}\z/', $currency)) {
            throw new \InvalidArgumentException('Use a three-letter currency code.');
        }
        if (count($history) > 100 || !array_all($history, static fn (int|float $point): bool => is_finite($point))) {
            throw new \InvalidArgumentException('Use up to 100 numeric samples.');
        }
    }

    public function formatted(string $locale): ?string
    {
        if (null === $this->value || !is_finite($this->value)) {
            return null;
        }
        if (null !== $this->currency) {
            return strval(new \NumberFormatter($locale, \NumberFormatter::CURRENCY)->formatCurrency(
                $this->value,
                $this->currency
            ));
        }

        return trim(
            (string) new \NumberFormatter($locale, \NumberFormatter::DECIMAL)->format($this->value)
            .' '
            .($this->unit ?? '')
        );
    }

    public function trend(string $locale): ?string
    {
        if (null === $this->value || null === $this->previous || !is_finite($this->previous) || 0.0 === (float) $this->previous) {
            return null;
        }
        $change = ($this->value - $this->previous) / abs($this->previous);
        if (!is_finite($change)) {
            return null;
        }
        $formatter = new \NumberFormatter($locale, \NumberFormatter::PERCENT);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);

        return ($change > 0 ? '+' : '').(string) $formatter->format($change);
    }
}
