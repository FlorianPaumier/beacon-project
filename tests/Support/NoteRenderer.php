<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;

final readonly class NoteRenderer implements DefinitionRenderer
{
    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof Note;
    }

    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        return $definition instanceof Note ? '<p>'.htmlspecialchars($definition->text).'</p>' : '';
    }
}
