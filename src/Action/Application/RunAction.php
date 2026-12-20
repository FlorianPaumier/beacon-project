<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\Application;

use Devgeek\BeaconAdmin\Action\Application\Port\ModalForm;
use Devgeek\BeaconAdmin\Action\Application\Port\ModalFormFactory;
use Devgeek\BeaconAdmin\Action\Domain\ActionDefinition;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

final readonly class RunAction
{
    public function __construct(
        private Authorizer $authorizer,
        private ValueEvaluator $evaluator,
        private ?ModalFormFactory $forms = null
    ) {
    }

    /**
     * @throws \Throwable
     */
    public function authorize(ActionDefinition $action, ?object $record, mixed $subject): ?EvaluationContext
    {
        if (
            (
                $action->recordRequired
                && null === $record
            )
            || !$this->authorizer->can($action->ability, $record ?? $subject)
        ) {
            return null;
        }

        $context = EvaluationContext::empty($action->name)
            ->withNamed('action', $action)
            ->withNamed('record', $record)
            ->withTyped($action);
        if (null !== $record) {
            $context = $context->withTyped($record);
        }

        if (
            false !== $this->evaluator->evaluate($action->display->hidden, $context)
            || true !== $this->evaluator->evaluate($action->display->visible, $context)
            || false !== $this->evaluator->evaluate($action->disabled, $context)
        ) {
            return null;
        }

        return $context;
    }

    /** @throws \Throwable */
    public function form(ActionDefinition $action, EvaluationContext $context, ?object $record, string $key): ?ModalForm
    {
        $modal = $action->modal;
        if (null === $modal || [] === $modal->components) {
            return null;
        }

        $factory = $this->forms ?? throw new \LogicException('A ModalFormFactory is required for action modal fields.');
        // @mago-expect analysis:mixed-assignment
        $data = $this->evaluator->evaluate($modal->fill, $context) ?? [];
        if (!\is_array($data)) {
            throw new \UnexpectedValueException('Action fillForm() must return an array.');
        }

        $initial = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($data as $field => $value) {
            if (!\is_string($field)) {
                throw new \UnexpectedValueException('Action fillForm() must return data keyed by field name.');
            }
            $initial[$field] = $value;
        }

        return $factory->create(
            new ModalFormRequest($key, $modal->components, $initial, $record, $modal->readOnly, $modal->template)
        );
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws \Throwable
     */
    public function execute(ActionDefinition $action, EvaluationContext $context, array $data): void
    {
        $this->evaluator->evaluate($action->handle, $context->withNamed('data', $data));
    }

    /** @throws \Throwable */
    public function label(Label|\Closure|null $value, EvaluationContext $context, ?Label $default = null): ?Label
    {
        // @mago-expect analysis:mixed-assignment
        $resolved = $this->evaluator->evaluate($value, $context);

        return match (true) {
            null === $resolved => $default,
            $resolved instanceof Label => $resolved,
            \is_string($resolved) => Label::literal($resolved),
            default => throw new \UnexpectedValueException('An action label must resolve to a string or Label.')
        };
    }
}
