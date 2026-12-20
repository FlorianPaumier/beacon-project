<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\UI\Render;

use Devgeek\BeaconAdmin\Infolist\Domain\EntryDefinition;
use Devgeek\BeaconAdmin\Infolist\Domain\EntryKind;
use Devgeek\BeaconAdmin\Schema\Application\KeyCollisionGuard;
use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StateReader;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\UI\Render\ComponentRendering;
use Devgeek\BeaconAdmin\Schema\UI\Render\RenderTrail;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\CssColor;
use Devgeek\BeaconAdmin\Shared\Domain\EnumPresentation;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\UrlPolicy;
use Devgeek\BeaconAdmin\Shared\UI\Twig\LabelExtension;
use Twig\Environment;
use Twig\Markup;

// @mago-expect lint:cyclomatic-complexity
final readonly class EntryRenderer implements DefinitionRenderer
{
    private const int LIMIT = 100;

    public function __construct(
        private Environment $twig,
        private ValueEvaluator $evaluator,
        private ComponentRendering $rendering,
        private RenderTrail $trail,
        private LabelExtension $labels
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof EntryDefinition;
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Throwable
     * @throws \Twig\Error\LoaderError
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Error\SyntaxError
     */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof EntryDefinition) {
            throw new \InvalidArgumentException('Expected an entry definition.');
        }
        $path = $this->rendering->path($definition);
        if ($this->rendering->isHidden($definition, 'Entry '.$path->value, $context)) {
            return '';
        }

        // @mago-expect analysis:mixed-assignment
        $state = $this->state($definition, $context);
        $formatted = match ($definition->kind) {
            EntryKind::Text => $this->text($state),
            EntryKind::Image => self::url($state),
            EntryKind::Gallery => is_array($state)
                ? array_filter(
                    array_map(self::url(...), array_slice($state, offset: 0, length: self::LIMIT)),
                    is_string(...)
                )
                : [],
            EntryKind::Icon => self::icon($state),
            EntryKind::Color => \is_string($state) ? CssColor::parse($state)->toHex() : null,
            EntryKind::KeyValue => \is_array($state)
                ? array_map($this->text(...), \array_slice($state, offset: 0, length: self::LIMIT, preserve_keys: true))
                : null,
            EntryKind::Repeatable => $this->rows($definition, $path, $state, $context)
        };

        return $this->twig->render('@BeaconAdmin/infolist/entry.html.twig', [
            'id' => $path->htmlId(),
            'kind' => $definition->kind->value,
            'label' => $definition->label,
            'value' => $formatted,
            'placeholder' => $definition->placeholder,
            'badge' => $definition->badge,
            'copy' => $definition->options['copy'] ?? false,
            'template' => $definition->options['template'] ?? null,
            'url' => is_string($formatted) && '' !== $formatted
                ? self::url($this->evaluator->evaluate(
                    $definition->options['url'] ?? null,
                    $context->withNamed('state', $state)
                ))
                : null,
        ]);
    }

    /**
     * @throws \Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter
     * @throws \InvalidArgumentException
     * @throws \ReflectionException
     * @throws \Throwable
     */
    private function state(EntryDefinition $definition, EvaluationContext $context): mixed
    {
        // @mago-expect analysis:mixed-assignment
        $state = $this->evaluator->evaluate($definition->state, $context);
        $reader = $context->typed(StateReader::class);
        if (null === $state && $reader instanceof StateReader) {
            $path = $definition->readPath->resolve($this->trail->container());
            // @mago-expect analysis:mixed-assignment
            $state = $reader->get('/'.$path->value);
        }

        // @mago-expect analysis:mixed-assignment
        $state ??= $this->evaluator->evaluate($definition->default, $context);

        return null === $definition->format || null === $state ? $state : ($definition->format)($state);
    }

    private static function url(mixed $value): ?string
    {
        return is_string($value) && '' !== trim($value) && UrlPolicy::allows(trim($value)) ? trim($value) : null;
    }

    /** @throws \InvalidArgumentException */
    private static function icon(mixed $state): ?string
    {
        return match ($state) {
            true => 'heroicons:check-circle',
            false => 'heroicons:x-circle',
            default => \is_string($state) ? Icon::from($state)->name : null
        };
    }

    /** @throws \InvalidArgumentException */
    private function text(mixed $state): ?string
    {
        return match (true) {
            $state instanceof \BackedEnum => $this->labels->label(EnumPresentation::of($state)->label),
            $state instanceof \DateTimeInterface => $state->format('Y-m-d H:i'),
            \is_bool($state) => $state ? '✓' : '—',
            \is_array($state) => (string) json_encode(
                \array_slice($state, offset: 0, length: self::LIMIT),
                JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR
            ),
            \is_scalar($state) => (string) $state,
            default => null
        };
    }

    /**
     * @return list<Markup>
     *
     * @throws \Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey
     * @throws \InvalidArgumentException
     * @throws \Throwable
     */
    private function rows(
        EntryDefinition $definition,
        ComponentPath $path,
        mixed $state,
        EvaluationContext $context
    ): array {
        if (!\is_array($state) || true === $context->named('beaconRepeatedEntry')) {
            return [];
        }
        new KeyCollisionGuard()->assertUnique(new SchemaDefinition($definition->entries));
        $rows = [];
        // @mago-expect analysis:mixed-assignment
        foreach (\array_slice($state, offset: 0, length: self::LIMIT, preserve_keys: true) as $key => $data) {
            if (!\is_array($data)) {
                continue;
            }

            $rowContext = $context->withTyped(StateStore::from(new StateTree($data)))
                ->withNamed('beaconRepeatedEntry', true);
            $rowPath = $path->child(new ComponentKey('row-'.hash('xxh128', (string) $key)));
            $html = $this->rendering->within(
                StatePath::root(),
                /** @throws \Throwable */
                fn (): string => $this->rendering->children(
                    $definition->entries,
                    $rowPath,
                    $this->rendering->level(),
                    $rowContext
                )
            );
            $fragment = $this->rendering->fragment($html);
            if (null !== $fragment) {
                $rows[] = $fragment;
            }
        }

        return $rows;
    }
}
