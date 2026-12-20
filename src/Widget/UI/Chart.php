<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Widget\UI;

/** @api */
final readonly class Chart implements ChartRenderer
{
    public float $maximum;

    /**
     * @param list<string>                       $labels
     * @param array<string,array<int,int|float>> $datasets
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $type,
        public array $labels,
        public array $datasets,
        public ?ChartRenderer $renderer = null
    ) {
        if (!in_array($type, ['line', 'area', 'bar', 'stacked', 'doughnut'], strict: true)) {
            throw new \InvalidArgumentException('Unknown chart type.');
        }
        if ([] === $datasets || count($datasets) > 6 || count($labels) > 100 || [] === $labels) {
            throw new \InvalidArgumentException('Use one to six datasets and one to 100 labels.');
        }
        $peaks = array_fill(0, count($labels), value: 0.0);
        foreach ($datasets as $values) {
            if (count($values) !== count($labels) || !array_is_list($values)) {
                throw new \InvalidArgumentException('Each label needs one value in every dataset.');
            }
            foreach ($values as $index => $value) {
                if (!is_finite($value) || $value < 0) {
                    throw new \InvalidArgumentException('Chart values must be finite and nonnegative.');
                }
                $peak = $peaks[$index] ?? 0.0;
                $peaks[$index] = 'stacked' === $type ? $peak + $value : max($peak, $value);
            }
        }
        $maximum = (float) max($peaks);
        if (!is_finite($maximum)) {
            throw new \InvalidArgumentException('Stacked chart totals must be finite.');
        }
        $this->maximum = $maximum;
    }

    #[\Override]
    public function template(): string
    {
        return $this->renderer?->template() ?? '@BeaconAdmin/widget/chart.html.twig';
    }
}
