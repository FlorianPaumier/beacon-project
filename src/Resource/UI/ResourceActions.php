<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Action\UI\Builder\Action;
use Devgeek\BeaconAdmin\Form\Domain\Relationship;
use Devgeek\BeaconAdmin\Form\UI\Builder\Select;
use Devgeek\BeaconAdmin\Resource\Application\RelatedRecords;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;

/** @api */
final class ResourceActions
{
    /**
     * @param \Closure(object):void $attach
     * @param \Closure(object):void $detach
     *
     * @return array<string,Action>
     *
     * @throws \InvalidArgumentException
     */
    public static function links(string $url, RelatedRecords $options, \Closure $attach, \Closure $detach): array
    {
        $field = Select::make('related')
            ->required()
            ->relationship(new Relationship($url, $options->label(...)));

        return [
            'attach' => Action::make('attach')
                ->authorize(RecordAbility::Update)
                ->schema([$field])
                ->action(
                    /**
                     * @param array<string,mixed> $data
                     *
                     * @throws \DomainException
                     */
                    static function (array $data) use ($options, $attach): void {
                        // @mago-expect analysis:mixed-assignment
                        $key = $data['related'] ?? null;
                        if (!is_string($key)) {
                            throw new \DomainException('Expected a related identifier.');
                        }
                        $attach($options->resolve($key));
                    }
                ),
            'detach' => Action::make('detach')
                ->authorize(RecordAbility::Update)
                ->recordRequired()
                ->requiresConfirmation()
                ->action($detach),
        ];
    }

    /**
     * @param \Closure(object):void $copy
     *
     * @throws \InvalidArgumentException
     */
    public static function duplicate(\Closure $copy): Action
    {
        return Action::make('duplicate')
            ->recordRequired()
            ->authorize(RecordAbility::Replicate)
            ->requiresConfirmation()
            ->action($copy);
    }

    /**
     * @param \Closure(object):bool $archived
     * @param \Closure(object):void $archive
     * @param \Closure(object):void $restore
     * @param \Closure(object):void $purge
     *
     * @return array<string,Action>
     *
     * @throws \InvalidArgumentException
     * @throws \ValueError
     */
    public static function softDeletes(\Closure $archived, \Closure $archive, \Closure $restore, \Closure $purge): array
    {
        return [
            'delete' => Action::make('delete')
                ->authorize(RecordAbility::Delete)
                ->recordRequired()
                ->hidden($archived)
                ->requiresConfirmation()
                ->action($archive),
            'restore' => Action::make('restore')
                ->authorize(RecordAbility::Restore)
                ->recordRequired()
                ->visible($archived)
                ->requiresConfirmation()
                ->action($restore),
            'forceDelete' => Action::make('forceDelete')
                ->authorize(RecordAbility::ForceDelete)
                ->recordRequired()
                ->visible($archived)
                ->color(Color::Danger)
                ->requiresConfirmation()
                ->action($purge),
        ];
    }
}
