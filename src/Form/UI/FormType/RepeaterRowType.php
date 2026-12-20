<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\FormType;

use Devgeek\BeaconAdmin\Form\Domain\FieldDefinition;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

// @mago-expect analysis:excess-template-parameter
/** @phpstan-extends AbstractType<array<string, mixed>> */
final class RepeaterRowType extends AbstractType
{
    public function __construct(
        private readonly SchemaForm $schema
    ) {
    }

    /**
     * @throws \Symfony\Component\OptionsResolver\Exception\AccessException
     * @throws \Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException
     */
    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('beacon_fields')->setAllowedTypes('beacon_fields', 'array');
    }

    /** @throws \Throwable */
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<FieldDefinition> $fields */
        $fields = $options['beacon_fields'] ?? [];
        $this->schema->buildRow($builder, $fields);
    }
}
