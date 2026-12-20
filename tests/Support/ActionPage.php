<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Action\UI\Builder\Action;
use Devgeek\BeaconAdmin\Action\UI\Live\ActionHost;
use Devgeek\BeaconAdmin\Form\UI\Builder\EmailInput;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/** @internal */
#[AsLiveComponent('ActionPage', template: 'action-page.html.twig')]
class ActionPage
{
    use ActionHost;
    use DefaultActionTrait;

    #[LiveProp]
    public bool $ran = false;

    /** @var list<string> */
    #[LiveProp]
    public array $rows = ['first', 'second'];

    #[LiveProp]
    public string $archived = '';

    #[LiveAction]
    public function reorder(): void
    {
        $this->rows = array_reverse($this->rows);
    }

    protected function findActionRecord(string $action, string $recordKey): ?object
    {
        return 'archiveRow' === $action && \in_array($recordKey, $this->rows, strict: true)
            ? new ActionRow($recordKey)
            : null;
    }

    /** @throws \Throwable */
    #[\Override]
    protected function actions(): iterable
    {
        yield Action::make('positionalEmail')
            ->authorize(RecordAbility::View)
            ->schema([EmailInput::make('email')])
            ->fillForm(/** @return list<string> */ static fn (): array => ['original@example.test'])
            ->action(function (): void {
                $this->ran = true;
            });

        yield Action::make('editEmail')
            ->authorize(RecordAbility::View)
            ->schema([EmailInput::make('email')->required()])
            ->fillForm(/** @return array<string, string> */ static fn (): array => ['email' => 'original@example.test'])
            ->action(
                /** @param array<string, mixed> $data */
                function (array $data): void {
                    $this->archived = (string) ($data['email'] ?? '');
                }
            );

        yield Action::make('archive')
            ->authorize(RecordAbility::View)
            ->requiresConfirmation()
            ->modalHeading('Archive entry')
            ->modalDescription('Archive this entry from the active list.')
            ->action(function (): void {
                $this->ran = true;
            });

        yield Action::make('archiveRow')
            ->authorize(RecordAbility::View)
            ->recordRequired()
            ->requiresConfirmation()
            ->modalHeading(static fn (ActionRow $record): string => 'Archive '.$record->id)
            ->action(function (ActionRow $record): void {
                $this->archived = $record->id;
            });
    }
}
