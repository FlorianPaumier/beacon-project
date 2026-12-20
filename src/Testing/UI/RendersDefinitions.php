<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Testing\UI;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;
use Twig\Error\RuntimeError;

/**
 * Renders a definition with bk_render() in the test kernel, as a page would.
 * The host application's kernel must register BeaconAdminBundle and TwigBundle.
 *
 * @api
 *
 * @phpstan-require-extends KernelTestCase
 */
trait RendersDefinitions
{
    /**
     * @throws \Throwable what a closure or a renderer throws, unwrapped from Twig
     */
    protected function renderDefinition(object $definition, ?EvaluationContext $context = null): string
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
     * Fails unless rendering throws the exception, whose message contains the text.
     *
     * @param class-string<\Throwable> $exception
     *
     * @throws \Throwable
     */
    protected function assertRenderFails(
        object $definition,
        string $exception,
        string $message,
        ?EvaluationContext $context = null
    ): void {
        try {
            $this->renderDefinition($definition, $context);
        } catch (\Throwable $thrown) {
            static::assertInstanceOf($exception, $thrown);
            static::assertStringContainsString($message, $thrown->getMessage());

            return;
        }

        static::fail('The definition was rendered.');
    }
}
