<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\IconAlias;

/**
 * Icon positions owned by Shared.
 *
 * @api
 */
enum SharedIconAlias: string implements IconAlias
{
    case ModalClose = 'shared.modal.close';
    case BreadcrumbsSeparator = 'shared.breadcrumbs.separator';
    case PaginationNext = 'shared.pagination.next';
    case PaginationPrevious = 'shared.pagination.previous';
    case SectionCollapse = 'shared.section.collapse';

    #[\Override]
    public function getKey(): string
    {
        return $this->value;
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function getDefault(): Icon
    {
        return Icon::named(match ($this) {
            self::ModalClose => 'heroicons:x-mark',
            self::BreadcrumbsSeparator, self::PaginationNext => 'heroicons:chevron-right',
            self::PaginationPrevious => 'heroicons:chevron-left',
            self::SectionCollapse => 'heroicons:chevron-down',
        });
    }
}
