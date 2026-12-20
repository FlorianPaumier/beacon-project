<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

final class EvaluationWiringTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    public function testOnlyServicesThatOptedInAreInjected(): void
    {
        $evaluator = static::getContainer()->get('test.evaluator');
        static::assertInstanceOf(ValueEvaluator::class, $evaluator);

        static::assertInstanceOf(
            TranslatorInterface::class,
            $evaluator->evaluate(
                static fn (TranslatorInterface $translator): object => $translator,
                EvaluationContext::empty()
            )
        );

        $this->expectException(UnresolvableParameter::class);
        $evaluator->evaluate(static fn (Environment $twig): object => $twig, EvaluationContext::empty());
    }

    /** @throws \Throwable */
    public function testLabelsAreEscapedAndOnlyKeysAreTranslated(): void
    {
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);
        $template = $twig->createTemplate('{{ label|bk_label }}');

        static::assertSame('&lt;b&gt;', $template->render(['label' => Label::literal('<b>')]));
        static::assertSame('Hello Ada', $template->render(['label' => Label::trans('Hello %name%', [
            '%name%' => 'Ada',
        ])]));
    }
}
