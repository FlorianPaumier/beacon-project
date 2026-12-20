<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

enum Presentation
{
    case Page;
    case Modal;
    case SlideOver;

    /** @return array<string,string>|null */
    public function destination(string $action, ?string $record, string $after, ?string $view): ?array
    {
        if (in_array($action, ['delete', 'forceDelete'], strict: true) && null !== $view) {
            return [];
        }
        if (self::Page !== $this) {
            return null;
        }

        return match ($action) {
            'create' => 'another' === $after ? ['operation' => 'create'] : [],
            'edit' => 'continue' === $after && null !== $record ? ['operation' => 'edit', 'record' => $record] : [],
            default => null
        };
    }
}
