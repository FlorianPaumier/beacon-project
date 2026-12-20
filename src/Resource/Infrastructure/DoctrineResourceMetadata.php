<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Infrastructure;

use Devgeek\BeaconAdmin\Resource\Application\ResourceMetadata;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

/** @internal */
final readonly class DoctrineResourceMetadata implements ResourceMetadata
{
    private const array INPUTS = [
        'string' => 'TextInput',
        'text' => 'Textarea',
        'smallint' => 'IntegerInput',
        'integer' => 'IntegerInput',
        'decimal' => 'DecimalInput',
        'boolean' => 'Toggle',
        'date' => 'DatePicker',
        'date_immutable' => 'DatePicker',
        'datetime' => 'DateTimePicker',
        'datetime_immutable' => 'DateTimePicker',
    ];

    public function __construct(
        private EntityManagerInterface $manager
    ) {
    }

    /** @throws \Throwable */
    #[\Override]
    public function fields(string $entity): array
    {
        $metadata = $this->manager->getClassMetadata($entity);
        $id = $metadata->getSingleIdentifierFieldName();
        if (!in_array(
            $metadata->getTypeOfField($id),
            ['integer', 'smallint', 'bigint', 'string', 'guid'],
            strict: true
        )) {
            throw new \InvalidArgumentException('Use a custom store for this identifier.');
        }
        $fields = [];
        foreach ($metadata->fieldMappings as $name => $mapping) {
            if (
                $name === $id
                || preg_match(
                    '/pass|secret|token|salt|hash|credential|key|otp|auth|tenant|role|permission|admin|private|billing|card|ssn|digest|signature|recovery/i',
                    $name
                )
            ) {
                continue;
            }
            $property = new \ReflectionProperty($entity, $name);
            $input = self::INPUTS[$mapping->type] ?? null;
            if (null === $input || $property->isReadOnly()) {
                continue;
            }
            $choices = [];
            if (null !== $mapping->enumType && enum_exists($mapping->enumType)) {
                $input = 'Select';
                foreach ($mapping->enumType::cases() as $case) {
                    $choices[$case->name] = $case->value;
                }
            }
            $fields[$name] = [
                'input' => [] === $property->getAttributes(Email::class) ? $input : 'EmailInput',
                'required' => 'Toggle' !== $input
                        && (
                            !$mapping->nullable
                            || [] !== $property->getAttributes(NotBlank::class)
                            || [] !== $property->getAttributes(NotNull::class)
                        ),
                'choices' => $choices,
            ];
        }

        return $fields;
    }
}
