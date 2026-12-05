<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\TabDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TabsDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/**
 * Every visible tab is rendered, on the server, in the page: the browser only shows one panel at a time.
 * The active tab comes from the definition, never from the request.
 *
 * @api
 */
final readonly class TabsRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
        private ComponentRendering $rendering,
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof TabsDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof TabsDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Tabs "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $level = $this->rendering->level();
        $tabs = [];

        foreach ($definition->slots()->default as $tab) {
            if (!$tab instanceof TabDefinition) {
                throw new \InvalidArgumentException(\sprintf('%s: only tabs can be placed in tabs, got %s.', $subject, $tab::class));
            }

            $tabPath = $path->child($tab->key());
            $tabSubject = \sprintf('Tab "%s"', $tabPath->value);

            if ($this->rendering->isHidden($tab, $tabSubject, $context)) {
                continue;
            }

            $scope = $this->values->scope($tabSubject, $context);
            $columns = $tab->columns ?? $this->rendering->columns();
            $multiple = null !== $columns && PlacementStyle::isMultiple($columns);
            $tabs[] = [
                'key' => $tab->key()->value,
                'id' => $tabPath->htmlId(),
                'label' => $scope->label('label', $tab->label),
                'badge' => $scope->nullableString('badge', $tab->badge),
                'body' => $this->rendering->fragment($this->rendering->children($tab->slots()->default, $tabPath, $level, $context, columns: $columns)),
                'style' => $multiple ? PlacementStyle::responsive('columns', $columns) : null,
                'container' => null !== $columns && $multiple && [] !== $columns->container,
                'active' => false,
            ];
        }

        if ([] === $tabs) {
            return '';
        }

        $tabs[$this->activeIndex($definition, array_column($tabs, column_key: 'key'))]['active'] = true;

        $values = [];

        if ($definition->persistTab) {
            $values['storageKey'] = 'beacon:tabs:'.$path->htmlId();
        }

        if (null !== $definition->queryParam) {
            $values['queryParam'] = $definition->queryParam;
        }

        return $this->twig->render('@BeaconAdmin/render/tabs.html.twig', [
            'id' => $path->htmlId(),
            'values' => $values,
            'label' => $this->values->scope($subject, $context)->label('label', $definition->label),
            'vertical' => $definition->vertical,
            'contained' => $definition->contained,
            'tabs' => $tabs,
        ]);
    }

    /** @param array<int, string> $keys */
    private function activeIndex(TabsDefinition $definition, array $keys): int
    {
        if (null !== $definition->activeKey) {
            foreach ($keys as $index => $key) {
                if ($key === $definition->activeKey->value) {
                    return $index;
                }
            }
        }

        $position = $definition->activePosition;

        return null !== $position && $position >= 1 && $position <= \count($keys) ? $position - 1 : 0;
    }
}
