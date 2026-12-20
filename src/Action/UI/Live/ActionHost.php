<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\UI\Live;

use Devgeek\BeaconAdmin\Action\Application\Port\ModalForm;
use Devgeek\BeaconAdmin\Action\Application\RunAction;
use Devgeek\BeaconAdmin\Action\Domain\ActionDefinition;
use Devgeek\BeaconAdmin\Action\UI\Builder\Action;
use Devgeek\BeaconAdmin\Notification\Application\Port\NotificationSender;
use Devgeek\BeaconAdmin\Notification\Domain\NotificationMessage;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Humanizer;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Twig\LabelExtension;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;

/** Use in the root LiveComponent. Record keys must be stable and resolved inside the host's scope. @api */
/** @api */
// @mago-expect lint:cyclomatic-complexity,too-many-methods
trait ActionHost
{
    use ComponentToolsTrait;

    /** @var array<array-key,object> Only for rendering triggers. Commands always reload. */
    private array $triggerRecords = [];

    /** @var array{name: string, recordKey: ?string}|null */
    #[LiveProp]
    public ?array $mountedAction = null;

    /** @var array<string, mixed> */
    #[LiveProp(writable: true)]
    public array $actionData = [];

    private RunAction $actionRunner;
    private NotificationSender $actionNotifications;
    private LabelExtension $actionLabels;
    private ?ModalForm $submittedActionForm = null;

    #[Required]
    public function setActionServices(
        RunAction $runner,
        NotificationSender $notifications,
        LabelExtension $labels
    ): void {
        $this->actionRunner = $runner;
        $this->actionNotifications = $notifications;
        $this->actionLabels = $labels;
    }

    /** @return iterable<Action|ActionDefinition> */
    abstract protected function actions(): iterable;

    /** Return the scoped record for this action and stable key, or null if it has left the scope. */
    // @mago-expect analysis:unused-parameter
    protected function findActionRecord(string $action, string $recordKey): ?object
    {
        return null;
    }

    // @mago-expect analysis:unused-parameter
    protected function actionSubject(string $action): mixed
    {
        return null;
    }

    /**
     * @return array{name: string, recordKey: ?string, label: Label, color: Color}|null
     *
     * @throws \Throwable
     */
    public function actionTrigger(string $name, ?string $recordKey = null): ?array
    {
        $resolved = $this->resolveAction($name, $recordKey, $this->triggerRecords[$recordKey ?? ''] ?? null);
        if (null === $resolved) {
            return null;
        }

        [$action, $context] = $resolved;

        return [
            'name' => $name,
            'recordKey' => $recordKey,
            'label' => $this->actionLabel($action, $context),
            'color' => $action->color,
        ];
    }

    /** @throws \Throwable */
    #[LiveAction]
    public function openAction(#[LiveArg] string $name, #[LiveArg] ?string $recordKey = null): void
    {
        [$action, $context, $record] = $this->resolveAction($name, $recordKey) ?? throw new AccessDeniedHttpException();
        if (null === $action->modal) {
            $this->finishAction($action, $context, []);

            return;
        }

        $key = $this->actionFormKey($name, $recordKey);
        $form = $this->actionRunner->form($action, $context, $record, $key);
        $this->mountedAction = ['name' => $name, 'recordKey' => $recordKey];
        $this->actionData = $form?->viewValues() ?? [];
    }

    /** @throws \Throwable */
    #[\Symfony\UX\LiveComponent\Attribute\PreReRender]
    public function refreshActionFields(): void
    {
        $mounted = $this->mountedAction;
        if (null === $mounted) {
            return;
        }
        [$action, $context, $record] = $this->resolveAction(
            $mounted['name'],
            $mounted['recordKey']
        ) ?? throw new AccessDeniedHttpException();
        $form = $this->actionRunner->form(
            $action,
            $context,
            $record,
            $this->actionFormKey($mounted['name'], $mounted['recordKey'])
        );
        if ($form instanceof \Devgeek\BeaconAdmin\Action\Application\Port\ReactiveModalForm) {
            $this->actionData = $form->synchronize($this->actionData);
        }
    }

    /** @throws \Throwable */
    #[LiveAction]
    public function submitAction(): void
    {
        $mounted = $this->mountedAction ?? throw new AccessDeniedHttpException();
        [$action, $context, $record] = $this->resolveAction(
            $mounted['name'],
            $mounted['recordKey']
        ) ?? throw new AccessDeniedHttpException();
        if (null === $action->modal || $action->modal->readOnly) {
            throw new AccessDeniedHttpException();
        }

        $form = $this->actionRunner->form(
            $action,
            $context,
            $record,
            $this->actionFormKey($mounted['name'], $mounted['recordKey'])
        );
        $result = $form?->submit($this->actionData);
        if (null !== $result && [] !== $result->errors) {
            $this->submittedActionForm = $form;

            return;
        }

        $this->finishAction($action, $context, $result->data ?? []);
    }

    #[LiveAction]
    public function closeAction(): void
    {
        $this->mountedAction = null;
        $this->submittedActionForm = null;
        $this->actionData = [];
    }

    /**
     * @return array{key: string, heading: Label, description: ?Label, action: ActionDefinition, template: ?string, form: array<string, mixed>}|null
     *
     * @throws \Throwable
     */
    public function getActionModal(): ?array
    {
        $mounted = $this->mountedAction;
        if (null === $mounted) {
            return null;
        }

        $resolved = $this->resolveAction($mounted['name'], $mounted['recordKey']);
        if (null === $resolved) {
            return null;
        }

        [$action, $context, $record] = $resolved;
        $modal = $action->modal;
        if (null === $modal) {
            return null;
        }
        $key = $this->actionFormKey($mounted['name'], $mounted['recordKey']);
        $form = $this->submittedActionForm ?? $this->actionRunner->form($action, $context, $record, $key);

        return [
            'key' => $key,
            'heading' => $this->actionRunner->label($modal->heading, $context) ?? $this->actionLabel($action, $context),
            'description' => $this->actionRunner->label($modal->description, $context),
            'action' => $action,
            'template' => null === $form ? null : $modal->template ?? '@BeaconAdmin/form/fields.html.twig',
            'form' => $form?->renderData($this->actionData) ?? [],
        ];
    }

    /**
     * @return array{ActionDefinition, EvaluationContext, ?object}|null
     *
     * @throws \Throwable
     */
    private function resolveAction(string $name, ?string $recordKey, ?object $rendered = null): ?array
    {
        $matched = null;
        foreach ($this->actions() as $builder) {
            $key = $builder instanceof ActionDefinition ? $builder->name->value : $builder->getKey()?->value;
            if ($key !== $name) {
                continue;
            }
            if (null !== $matched) {
                throw new \LogicException(\sprintf('Action "%s" is declared more than once.', $name));
            }
            $matched = $builder instanceof ActionDefinition ? $builder : $builder->toDefinition();
        }

        if (null === $matched) {
            return null;
        }

        $record = null === $recordKey ? null : $rendered ?? $this->findActionRecord($name, $recordKey);
        if (null !== $recordKey && null === $record) {
            return null;
        }

        $context = $this->actionRunner->authorize($matched, $record, $this->actionSubject($name));

        return null === $context ? null : [$matched, $context, $record];
    }

    /** @throws \Throwable */
    private function actionLabel(ActionDefinition $action, EvaluationContext $context): Label
    {
        $name = $action->name->value;

        return
            $this->actionRunner->label($action->label, $context) ?? match ($name) {
                'create', 'edit', 'delete', 'restore', 'duplicate', 'view' => Label::trans(
                    'ui.'.$name,
                    domain: 'beacon_admin'
                ),
                default => Label::literal(Humanizer::humanize($name))
            }
        ;
    }

    private function actionFormKey(string $name, ?string $recordKey): string
    {
        return hash('sha256', static::class."\0".$name."\0".($recordKey ?? ''));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws \Throwable
     */
    protected function executeAction(ActionDefinition $action, EvaluationContext $context, array $data): void
    {
        $this->actionRunner->execute($action, $context, $data);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws \Throwable
     */
    private function finishAction(ActionDefinition $action, EvaluationContext $context, array $data): void
    {
        $this->executeAction($action, $context, $data);
        $this->closeAction();

        if (null !== $action->successNotification) {
            $message = new NotificationMessage(
                $this->actionLabels->label($action->successNotification),
                Color::Success
            );
            $this->actionNotifications->send($message);
            $this->emit('beacon:notifications', componentName: 'BeaconAdmin:Notification:ToastHost');
        }
    }
}
