<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** @api */
class LabelExtension extends AbstractExtension
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    /** @return list<TwigFilter> */
    #[\Override]
    public function getFilters(): array
    {
        return [new TwigFilter('bk_label', $this->label(...))];
    }

    /**
     * Returns plain text: Twig escapes it.
     *
     * @throws \InvalidArgumentException
     */
    public function label(Label $label): string
    {
        return $label->isTranslatable
            ? $this->translator->trans($label->text, $label->parameters, $label->domain)
            : $label->text;
    }
}
