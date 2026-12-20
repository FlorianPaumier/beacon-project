<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\FormType;

use Devgeek\BeaconAdmin\Form\Domain\FieldDefinition;
use Devgeek\BeaconAdmin\Form\Domain\FieldKind;
use Devgeek\BeaconAdmin\Schema\Application\ComponentWalker;
use Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility;
use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Shared\Application\Port\HtmlSanitizer;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

// @mago-expect lint:cyclomatic-complexity,kan-defect
final readonly class SchemaForm
{
    private const int MAX_ROWS = 100;

    public function __construct(
        private FormFactoryInterface $factory,
        private ResolveVisibility $visibility,
        private HtmlSanitizer $sanitizer
    ) {
    }

    // @mago-expect analysis:excess-template-parameter
    /**
     * @param array<array-key, mixed> $initial
     *
     * @phpstan-return FormInterface<mixed>
     *
     * @throws \InvalidArgumentException
     * @throws \OutOfBoundsException
     * @throws \Symfony\Component\OptionsResolver\Exception\InvalidOptionsException
     * @throws \Throwable
     */
    // @mago-expect lint:excessive-parameter-list,no-boolean-flag-parameter
    public function create(
        SchemaDefinition $schema,
        array $initial = [],
        string $name = 'data',
        bool $readOnly = false,
        ?string $csrfId = null,
        bool $preview = false,
        ?StateTree $state = null
    ): FormInterface {
        $root = $this->factory->createNamedBuilder($name, FormType::class, $initial, [
            'csrf_protection' => true,
            'csrf_token_id' => $csrfId ?? $name,
            'disabled' => $readOnly,
            'validation_groups' => $preview ? false : null,
        ]);
        $context = ResolveVisibility::context(StateStore::from($state ?? new StateTree($initial)), $schema->operation);
        $visibility = $this->visibility->resolve($schema, $context);
        $groups = ['' => $root];
        $fields = [];

        foreach (new ComponentWalker()->walk($schema) as $placed) {
            if (
                !$placed->definition instanceof FieldDefinition
                || null === $placed->statePath
                || $visibility->isHidden($placed->path)
            ) {
                continue;
            }

            $segments = $placed->statePath->segments();
            $fieldName = array_pop($segments);
            \assert(null !== $fieldName, description: 'A field has at least one state-path segment.');
            $group = $root;
            $path = '';
            foreach ($segments as $segment) {
                $parent = $group;
                $path .= '.'.$segment;
                if (!array_key_exists($path, $groups)) {
                    $groups[$path] = $parent->create($segment, FormType::class);
                    $parent->add($groups[$path]);
                }
                $group = $groups[$path];
            }

            $field = $placed->definition;
            $options = ['disabled' => $visibility->isDisabled($placed->path)];
            $this->add($group, $fieldName, $field, $options);
            $fields[] = [$group, $fieldName, $field, $options];
        }

        foreach ($fields as [$group, $fieldName, $field, $options]) {
            $this->depend($group, $fieldName, $field, $options);
        }

        return $root->getForm();
    }

    // @mago-expect analysis:excess-template-parameter
    /**
     * @param list<FieldDefinition> $fields
     *
     * @phpstan-param FormBuilderInterface<mixed> $row
     *
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\Form\Exception\InvalidArgumentException
     */
    public function buildRow(FormBuilderInterface $row, array $fields): void
    {
        $names = [];
        foreach ($fields as $field) {
            $name = $field->key->value;
            if (array_key_exists($name, $names)) {
                throw new \InvalidArgumentException('Duplicate repeater field: '.$name);
            }
            $names[$name] = true;
            $visibility = $field->visibility;
            $disabled = $field->disablement;
            if (
                !\is_bool($visibility->hidden)
                || !\is_bool($visibility->visible)
                || !\is_bool($disabled->disabled)
                || [] !== $visibility->hiddenOn
                || [] !== $visibility->visibleOn
                || [] !== $visibility->whenTruthy
                || [] !== $visibility->whenFalsy
                || $visibility->hiddenWhenAllChildrenHidden
                || [] !== $disabled->disabledOn
            ) {
                throw new \InvalidArgumentException('Repeater children support literal visibility and disabling.');
            }
            if ($visibility->hidden || !$visibility->visible) {
                continue;
            }
            $options = ['disabled' => $disabled->disabled];
            $this->add($row, $name, $field, $options);
            $this->depend($row, $name, $field, $options);
        }
    }

    // @mago-expect analysis:excess-template-parameter
    /**
     * @param array<string, mixed> $options
     *
     * @phpstan-param FormBuilderInterface<mixed> $parent
     *
     * @throws \InvalidArgumentException
     */
    private function add(FormBuilderInterface $parent, string $name, FieldDefinition $field, array $options = []): void
    {
        [$type, $defaults] = $this->typeOptions($field);
        $child = $parent->create($name, $type, $options + $defaults);

        if (null !== $field->default) {
            $child->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event) use ($field): void {
                if (null === $event->getData()) {
                    $event->setData($field->default);
                }
            });
        }
        if ('rich' === $field->editor) {
            $child->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event): void {
                // @mago-expect analysis:mixed-assignment
                $html = $event->getData();
                if (is_string($html)) {
                    $event->setData($this->sanitizer->sanitize($html));
                }
            });
        }
        if (FieldKind::Decimal === $field->kind) {
            $child->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event): void {
                // @mago-expect analysis:mixed-assignment
                $value = $event->getData();
                if (is_string($value)) {
                    $event->setData(str_replace(search: ',', replace: '.', subject: $value));
                }
            });
        }
        if (FieldKind::Tags === $field->kind) {
            $child->addModelTransformer(new CallbackTransformer(
                static fn (mixed $tags): string => is_array($tags) ? implode(', ', array_filter($tags, is_string(...))) : '',
                /** @return list<string> */
                static fn (?string $tags): array => array_values(array_unique(array_filter(
                    array_map(trim(...), explode(',', $tags ?? '')),
                    static fn (string $tag): bool => '' !== $tag
                )))
            ));
        }
        if (FieldKind::Repeater === $field->kind) {
            $keys = [];
            $child->addEventListener(
                FormEvents::PRE_SUBMIT,
                static function (FormEvent $event) use (&$keys): void {
                    // @mago-expect analysis:mixed-assignment
                    $input = $event->getData();
                    if (\is_array($input) && \count($input) > self::MAX_ROWS) {
                        $event->getForm()->addError(new FormError('form.row_limit'));
                        $event->setData([]);

                        return;
                    }
                    $keys = \is_array($input) ? array_keys($input) : [];
                },
                100
            );
            $child->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event) use (&$keys): void {
                // @mago-expect analysis:mixed-assignment
                $data = $event->getData();
                if (\is_array($data)) {
                    $event->setData(array_replace(
                        array_intersect_key(array_fill_keys($keys, value: null), $data),
                        $data
                    ));
                }
            });
        }
        $parent->add($child);
    }

    // @mago-expect analysis:excess-template-parameter
    /**
     * @param array<string, mixed> $options
     *
     * @phpstan-param FormBuilderInterface<mixed> $parent
     *
     * @throws \InvalidArgumentException
     */
    private function relationship(
        FormBuilderInterface $parent,
        string $name,
        FieldDefinition $field,
        array $options
    ): void {
        $relationship = $field->relationship;
        if (null !== $relationship) {
            if (null !== $field->dependsOn || [] !== $field->choices) {
                throw new \InvalidArgumentException('A remote relationship supplies its own choices.');
            }
            [$type, $defaults] = $this->typeOptions($field);
            $refresh = /** @throws \Throwable */ static function (FormEvent $event) use (
                $name,
                $type,
                $defaults,
                $options,
                $relationship
            ): void {
                // @mago-expect analysis:mixed-assignment
                $data = $event->getData();
                $values = is_array($data) ? $data : [];
                $choices = $relationship->choices(
                    $values[$name] ?? null,
                    $values[$relationship->dependsOn ?? ''] ?? null
                );
                $attr = array_filter(
                    [
                        'data-bk-relationship' => $relationship->url,
                        'data-bk-parent' => $relationship->dependsOn,
                        'data-bk-create' => $relationship->createScope,
                    ],
                    static fn (?string $value): bool => null !== $value
                );
                $event->getForm()->add($name, $type, $options + ['choices' => $choices, 'attr' => $attr] + $defaults);
            };
            $parent->addEventListener(FormEvents::PRE_SET_DATA, $refresh);
            $parent->addEventListener(FormEvents::PRE_SUBMIT, $refresh);
        }
    }

    // @mago-expect analysis:excess-template-parameter
    /**
     * @param array<string, mixed> $options
     *
     * @phpstan-param FormBuilderInterface<mixed> $parent
     *
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\Form\Exception\InvalidArgumentException
     */
    private function depend(
        FormBuilderInterface $parent,
        string $name,
        FieldDefinition $field,
        array $options = []
    ): void {
        if (null !== $field->relationship) {
            $this->relationship($parent, $name, $field, $options);

            return;
        }
        $resolve = $field->dependentChoices;
        $source = $field->dependsOn;
        if (null === $source || null === $resolve) {
            return;
        }
        if (true === ($options['disabled'] ?? false)) {
            return;
        }
        $names = array_keys($parent->all());
        $position = array_search($source, $names, strict: true);
        $dependentPosition = array_search($name, $names, strict: true);
        if (false === $position || false === $dependentPosition || $position >= $dependentPosition) {
            throw new \InvalidArgumentException('A dependent choice needs an earlier sibling field.');
        }

        [$type, $defaults] = $this->typeOptions($field);
        $refresh = /** @throws \Throwable */ static function (FormInterface $form, mixed $value) use (
            $name,
            $resolve,
            $type,
            $defaults,
            $options
        ): void {
            $form->add($name, $type, $options + ['choices' => self::checkedChoices($resolve($value))] + $defaults);
        };
        $parent->addEventListener(
            FormEvents::PRE_SET_DATA,
            /** @throws \Throwable */
            static function (FormEvent $event) use ($source, $refresh): void {
                // @mago-expect analysis:mixed-assignment
                $data = $event->getData();
                $refresh($event->getForm(), \is_array($data) ? $data[$source] ?? null : null);
            }
        );
        $parent->get($source)->addEventListener(
            FormEvents::POST_SUBMIT,
            /** @throws \Throwable */
            static function (FormEvent $event) use ($refresh): void {
                $sourceField = $event->getForm();
                $parentForm = $sourceField->getParent();
                if (null !== $parentForm) {
                    $refresh($parentForm, $sourceField->isSynchronized() ? $sourceField->getData() : null);
                }
            }
        );
    }

    // @mago-expect analysis:excess-template-parameter
    /**
     * @return array{class-string<FormTypeInterface<mixed>>, array<string, mixed>}
     *
     * @throws \InvalidArgumentException
     */
    private function typeOptions(FieldDefinition $field): array
    {
        $options = [
            'label' => $field->label,
            'help' => $field->help,
            'translation_domain' => false,
            'required' => $field->required,
        ];
        if ($field->required) {
            $options['constraints'] = [match ($field->kind) {
                FieldKind::Checkbox, FieldKind::Toggle => new Assert\IsTrue(),
                FieldKind::Repeater => new Assert\Count(min: 1),
                default => new Assert\NotBlank()
            }];
        }

        if (FieldKind::Email === $field->kind) {
            $options['constraints'][] = new Assert\Email();
        }

        /** @var (\Closure(mixed):?string)|null $rule */
        $rule = $field->rule;
        if (null !== $rule) {
            $options['constraints'][] = new Assert\Callback(static function (
                mixed $value,
                ExecutionContextInterface $context
            ) use ($rule): void {
                $error = $rule($value);
                if (is_string($error)) {
                    $context->addViolation($error);
                }
            });
        }
        if (null !== $field->upload) {
            $target = $field->upload;
            $options['constraints'][] = new Assert\Callback(static function (
                mixed $value,
                ExecutionContextInterface $context
            ) use ($target): void {
                if (null !== $target->validate($value)) {
                    $context->buildViolation('form.invalid_upload')
                        ->setTranslationDomain('beacon_admin')
                        ->addViolation();
                }
            });
        }
        if (FieldKind::Color === $field->kind) {
            $options['constraints'][] = new Assert\Regex('/^#[0-9a-fA-F]{6}\z/');
        }
        if (FieldKind::Decimal === $field->kind) {
            $options['constraints'][] = new Assert\Regex('/^-?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?\z/');
        }

        return $this->getFieldKind($field, $options);
    }

    /**
     * @return array<string, string|int>
     *
     * @throws \InvalidArgumentException
     */
    private static function checkedChoices(mixed $choices): array
    {
        if (!\is_array($choices) || \count($choices) > 100) {
            throw new \InvalidArgumentException('Choices need explicit labels and at most 100 values.');
        }

        $checked = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($choices as $label => $value) {
            if (!\is_string($label) || '' === trim($label) || (!\is_string($value) && !\is_int($value))) {
                throw new \InvalidArgumentException('Provide an explicit label for each choice.');
            }
            $checked[$label] = $value;
        }

        return $checked;
    }

    // @mago-expect analysis:excess-template-parameter
    /**
     * @param array<string, mixed> $options
     *
     * @return array{class-string<FormTypeInterface<mixed>>, array<string, mixed>}
     */
    private function getFieldKind(FieldDefinition $field, array $options = []): array
    {
        return match ($field->kind) {
            FieldKind::Text, FieldKind::Tags => [TextType::class, $options],
            FieldKind::Password => [PasswordType::class, $options + ['attr' => ['autocomplete' => 'new-password']]],
            FieldKind::Decimal => [TextType::class, $options + ['attr' => ['inputmode' => 'decimal']]],
            FieldKind::Hidden => [HiddenType::class, $options],
            FieldKind::Color => [ColorType::class, $options],
            FieldKind::Toggle => [CheckboxType::class, $options + ['attr' => ['role' => 'switch']]],
            FieldKind::DateTime => [
                DateTimeType::class,
                $options + ['widget' => 'single_text', 'input' => 'string', 'input_format' => 'Y-m-d H:i'],
            ],
            FieldKind::Time => [
                TimeType::class,
                $options + ['widget' => 'single_text', 'input' => 'string', 'input_format' => 'H:i'],
            ],
            FieldKind::Email => [EmailType::class, $options],
            FieldKind::Integer => [IntegerType::class, $options],
            FieldKind::Textarea => [
                TextareaType::class,
                $options + ['attr' => null === $field->editor ? [] : ['data-bk-editor-kind' => $field->editor]],
            ],
            FieldKind::Checkbox => [CheckboxType::class, $options],
            FieldKind::Select,
            FieldKind::Radio,
            FieldKind::CheckboxList,
            FieldKind::MultiSelect,
            FieldKind::SearchableSelect => [
                ChoiceType::class,
                $options
                    + [
                        'choices' => self::checkedChoices($field->choices),
                        'expanded' => in_array($field->kind, [FieldKind::Radio, FieldKind::CheckboxList], strict: true),
                        'multiple' => in_array(
                            $field->kind,
                            [FieldKind::MultiSelect, FieldKind::CheckboxList],
                            strict: true
                        ),
                        'attr' => FieldKind::SearchableSelect === $field->kind ? ['data-bk-searchable' => 'true'] : [],
                    ],
            ],
            FieldKind::Date => [
                DateType::class,
                $options + ['widget' => 'single_text', 'input' => 'string', 'input_format' => 'Y-m-d'],
            ],
            FieldKind::Repeater => [
                CollectionType::class,
                $options
                    + [
                        'entry_type' => RepeaterRowType::class,
                        'entry_options' => ['beacon_fields' => $field->row, 'label' => false],
                        'allow_add' => true,
                        'allow_delete' => true,
                        'prototype' => true,
                    ],
            ]
        };
    }
}
