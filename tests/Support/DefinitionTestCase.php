<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;
use Twig\Error\RuntimeError;

/**
 * @internal
 *
 * Renders a definition with bk_render() in the test kernel
 */
abstract class DefinitionTestCase extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    protected function render(object $definition, ?EvaluationContext $context = null): string
    {
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);

        $source = null === $context ? '{{ bk_render(definition) }}' : '{{ bk_render(definition, context) }}';

        try {
            return $twig->createTemplate($source)->render(['definition' => $definition, 'context' => $context]);
        } catch (RuntimeError $exception) {
            // Twig wraps what a function throws.
            throw $exception->getPrevious() ?? $exception;
        }
    }

    /**
     * @param class-string<\Throwable> $exception
     *
     * @throws \Throwable
     */
    protected function assertRenderFails(object $definition, string $exception, string $message): void
    {
        try {
            $this->render($definition);
        } catch (\Throwable $thrown) {
            static::assertInstanceOf($exception, $thrown);
            static::assertStringContainsString($message, $thrown->getMessage());

            return;
        }

        static::fail('The definition was rendered.');
    }
}
