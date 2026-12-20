<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Action\Domain\ActionDefinition;
use Devgeek\BeaconAdmin\Action\UI\Live\ActionHost;
use Devgeek\BeaconAdmin\Infolist\Domain\InfolistDefinition;
use Devgeek\BeaconAdmin\Panel\UI\Panels;
use Devgeek\BeaconAdmin\Resource\Application\VisibleRecords;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Table\UI\Live\TableHost;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// @mago-expect lint:too-many-methods
#[AsLiveComponent('BeaconAdmin:Resource', template: '@BeaconAdmin/resource/live.html.twig')]
class ResourcePage
{
    use ActionHost {
        submitAction as private submit;
    }
    use DefaultActionTrait;
    use InteractsWithRelationships;
    use TableHost {
        getTableView as private unfiltered;
        InteractsWithRelationships::tableUrl insteadof TableHost;
    }

    /**
     * @param array<string,mixed> $data
     *
     * @throws \Throwable
     */
    protected function executeAction(
        ActionDefinition $action,
        \Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext $context,
        array $data
    ): void {
        // @mago-expect analysis:mixed-assignment
        $record = $context->named('record');
        $event = new ResourceEvent(
            $this->panelKey,
            $this->resource(),
            $action->name->value,
            is_object($record) ? $record : null
        );
        $this->events->dispatch($event, ResourceEvent::BEFORE);
        $this->actionRunner->execute($action, $context, $data);
        $this->events->dispatch($event, ResourceEvent::AFTER);
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Throwable
     */
    #[LiveAction]
    public function submitAction(#[LiveArg] string $after = 'list'): ?\Symfony\Component\HttpFoundation\RedirectResponse
    {
        $mounted = $this->mountedAction;
        $this->submit();
        if (null !== $this->mountedAction || null === $mounted) {
            return null;
        }
        $destination = $this->resource()->presentation->destination(
            $mounted['name'],
            $mounted['recordKey'],
            $after,
            $this->viewKey
        );
        if (null === $destination) {
            return null;
        }
        $this->viewKey = null;

        return new \Symfony\Component\HttpFoundation\RedirectResponse($this->urls->generate($this->route(), [
            'page' => $this->pageKey,
        ]
        + $destination
        + $this->listState()));
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     * @throws NotFoundHttpException
     */
    public function route(): string
    {
        return $this->panels->resolve($this->panelKey, $this->pageKey)->route();
    }

    #[LiveProp]
    public ?string $heading = null;
    #[LiveProp]
    public ?string $subheading = null;
    #[LiveProp]
    public string $panelKey;
    #[LiveProp]
    public ?string $viewKey = null;

    public function __construct(
        private readonly Panels $panels,
        Authorizer $access,
        private readonly \Devgeek\BeaconAdmin\Shared\Application\Port\UrlGenerator $urls,
        private readonly ColumnPreferences $preferences,
        private readonly \Symfony\Contracts\EventDispatcher\EventDispatcherInterface $events
    ) {
        $this->access = $access;
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Throwable
     */
    public function mount(string $panelKey, string $pageKey, ?string $operation = null, ?string $record = null): void
    {
        $this->panelKey = $panelKey;
        $this->pageKey = $pageKey;
        if (in_array($operation, ['edit', 'view'], strict: true) !== (null !== $record)) {
            throw new NotFoundHttpException();
        }
        if (null === $operation) {
            return;
        }
        $this->resource()->operationAbility($operation);
        if ('view' === $operation) {
            $this->viewKey = $record;

            return;
        }
        $this->openAction($operation, $record);
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    #[\Override]
    public function resource(): ResourceDefinition
    {
        $entry = $this->panels->resolve($this->panelKey, $this->pageKey)->pages[$this->pageKey] ?? null;

        if (!$entry instanceof ResourceDefinition) {
            throw new NotFoundHttpException();
        }

        return $this->nested($entry);
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    #[\Override]
    protected function table(): Table
    {
        return $this->resource()->table();
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    #[\Override]
    protected function tableRecord(string $key): ?object
    {
        return $this->resource()->subject($key, $this->access);
    }

    /**
     * @return array<string,mixed>
     *
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \UnexpectedValueException
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function getTableView(): array
    {
        $view = $this->unfiltered();
        // @mago-expect analysis:mixed-assignment
        $rows = $view['rows'] ?? [];
        if (!is_array($rows)) {
            throw new \LogicException('Missing table rows.');
        }
        $this->triggerRecords = new VisibleRecords($this->resource()->store, $this->access)->load(array_keys($rows));
        $view['rows'] = array_intersect_key($rows, $this->triggerRecords);

        $table = $this->table();
        $scope = $this->columnScope($table);

        return $this->preferences->view($scope, $table) + $view;
    }

    /** @throws \Symfony\Component\HttpKernel\Exception\HttpException */
    private function columnScope(Table $table): ?string
    {
        $panel = $this->panels->resolve($this->panelKey, $this->pageKey);

        return $this->preferences->key($this->panelKey, $this->preferenceKey(), $table, $panel->preferences);
    }

    /** @throws \Symfony\Component\HttpKernel\Exception\HttpException */
    #[LiveAction]
    public function changeColumn(#[LiveArg] string $column, #[LiveArg] string $operation): void
    {
        $table = $this->table();
        $scope = $this->columnScope($table);
        $this->preferences->change($scope, $table, $column, $operation);
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    public function detail(): InfolistDefinition
    {
        $record = $this->tableRecord($this->viewKey ?? '') ?? throw new NotFoundHttpException();
        $resource = $this->resource();
        $details = $resource->details;

        return new InfolistDefinition(
            $details->key,
            $details->schema,
            $resource->store->data($record),
            RecordAbility::View,
            $record
        );
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    protected function actionSubject(string $_action): ResourceDefinition
    {
        return $this->resource();
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    protected function findActionRecord(string $action, string $recordKey): ?object
    {
        $definition = $this->resource()->actions[$action] ?? throw new NotFoundHttpException();

        return $definition->recordRequired ? $this->tableRecord($recordKey) : null;
    }

    /**
     * @return iterable<ActionDefinition>
     *
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    #[\Override]
    protected function actions(): iterable
    {
        return $this->resource()->actions;
    }
}
