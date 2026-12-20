<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\TextDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TextSize;
use Devgeek\BeaconAdmin\Schema\Domain\TextWeight;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Shared\UI\Render\ValueScope;
use Twig\Environment;

/** @api */
// @mago-expect lint:cyclomatic-complexity
final readonly class TextRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
        private ComponentRendering $rendering,
        private ValueEvaluator $evaluator
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof TextDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof TextDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Text "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $color = null === $definition->color ? null : $scope->enum('color', Color::class, $definition->color);
        $weight = null === $definition->weight ? null : $scope->enum('weight', TextWeight::class, $definition->weight);
        $size = null === $definition->size ? null : $scope->enum('size', TextSize::class, $definition->size);
        $classes = ['bk-component', 'bk-text'];

        if (null !== $color) {
            $classes[] = 'bk-text-colored bk-color-'.$color->value;
        }

        if (null !== $weight) {
            $classes[] = 'bk-text-'.$weight->value;
        }

        if (null !== $size) {
            $classes[] = 'bk-text-'.$size->value;
        }

        $content = $scope->label('content', $definition->content);
        $tooltip = $scope->label('tooltip', $definition->tooltip);

        return $this->twig->render('@BeaconAdmin/render/text.html.twig', [
            'id' => $path->htmlId(),
            'classes' => implode(' ', $classes),
            'inner_classes' => implode(' ', array_slice($classes, offset: 1)),
            'content' => $content,
            'badge' => $definition->badge,
            'color' => $color ?? Color::Primary,
            'tooltip' => '' === $tooltip ? null : $tooltip,
            ...$this->copy($definition, $scope, $content ?? '', $subject, $context),
        ]);
    }

    /**
     * What the template needs for the copy button. The text copied is the one shown, unless copyableState() names another.
     *
     * @return array<string, mixed>
     *
     * @throws \Throwable
     */
    private function copy(
        TextDefinition $definition,
        ValueScope $scope,
        string $content,
        string $subject,
        EvaluationContext $context
    ): array {
        $copyable = $scope->bool('copyable', $definition->copyable) && '' !== $content;

        if (!$copyable) {
            return ['copyable' => false];
        }

        $message = $scope->label('copyMessage', $definition->copyMessage);

        return [
            'copyable' => true,
            'copy_text' => null === $definition->copyableState
                ? $content
                : $this->state($subject, $definition->copyableState, $context),
            'copy_message' => '' === $message ? null : $message,
            'copy_duration' => $this->duration($subject, $definition->copyMessageDuration, $context),
        ];
    }

    /**
     * @throws InvalidDefinitionValue
     * @throws \Throwable
     */
    private function state(string $subject, string|int|float|\Closure $value, EvaluationContext $context): string
    {
        // @mago-expect analysis:mixed-assignment
        $state = $this->evaluator->evaluate($value, $context);

        return \is_string($state) || \is_int($state) || \is_float($state)
            ? (string) $state
            : throw InvalidDefinitionValue::returned($subject, 'copyableState', 'a string or a number', $state);
    }

    /**
     * @throws InvalidDefinitionValue
     * @throws \Throwable
     */
    private function duration(string $subject, int|\Closure $value, EvaluationContext $context): int
    {
        // @mago-expect analysis:mixed-assignment
        $duration = $this->evaluator->evaluate($value, $context);

        return \is_int($duration) && $duration >= 1
            ? $duration
            : throw InvalidDefinitionValue::returned(
                $subject,
                'copyMessageDuration',
                'a whole number of milliseconds, at least 1',
                $duration
            );
    }
}
