<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Panel;

use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Devgeek\BeaconAdmin\Widget\UI\Chart;
use Devgeek\BeaconAdmin\Widget\UI\ChartRenderer;
use Devgeek\BeaconAdmin\Widget\UI\Widget;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

final class ChartRendererTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    public function testBuiltInChartsNormalizeExtremeValues(): void
    {
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);
        $small = new Chart('bar', ['A'], ['Tiny' => [PHP_FLOAT_MIN / 2]]);
        $large = new Chart('doughnut', ['A', 'B'], ['Large' => [PHP_FLOAT_MAX, PHP_FLOAT_MAX]]);
        static::assertStringContainsString('height="172"', $twig->render($small->template(), ['chart' => $small, 'label' => 'Small']));
        $html = $twig->render($large->template(), ['chart' => $large, 'label' => 'Large']);
        static::assertSame(2, substr_count($html, needle: 'stroke-dasharray="50 50"'));
        static::assertStringContainsString('<th scope="row">B</th>', $html);

        try {
            new Chart('stacked', ['A'], ['First' => [PHP_FLOAT_MAX], 'Second' => [PHP_FLOAT_MAX]]);
            static::fail('An overflowing stack should be rejected.');
        } catch (\InvalidArgumentException $exception) {
            static::assertSame('Stacked chart totals must be finite.', $exception->getMessage());
        }
    }

    /** @throws \Throwable */
    public function testCustomTemplateReceivesFilteredDataAndEscapesLabels(): void
    {
        $renderer = new class implements ChartRenderer {
            #[\Override]
            public function template(): string
            {
                return 'widget-chart.html.twig';
            }
        };
        $widget = new Widget(
            'Orders & returns',
            RecordAbility::View,
            /** @throws \InvalidArgumentException */
            static fn (string $filter): Chart => new Chart(
                'bar',
                ['Mon'],
                [$filter => [7]],
                $renderer
            ),
            'chart'
        );
        self::bootKernel();
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);
        $html = $twig->render('@BeaconAdmin/widget/content.html.twig', ['item' => [
            'label' => $widget->label,
            'kind' => $widget->kind,
            'failed' => false,
            'data' => $widget->data('<store>', null),
        ]]);

        static::assertStringContainsString('<caption>Orders &amp; returns</caption>', $html);
        static::assertStringContainsString('<th scope="row">&lt;store&gt;</th><td>7</td>', $html);
    }
}
