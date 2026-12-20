<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Form;

use Devgeek\BeaconAdmin\Form\Domain\Relationship;
use Devgeek\BeaconAdmin\Form\Domain\UploadTarget;
use Devgeek\BeaconAdmin\Form\UI\Builder\CheckboxList;
use Devgeek\BeaconAdmin\Form\UI\Builder\ColorPicker;
use Devgeek\BeaconAdmin\Form\UI\Builder\DateTimePicker;
use Devgeek\BeaconAdmin\Form\UI\Builder\DecimalInput;
use Devgeek\BeaconAdmin\Form\UI\Builder\EmailInput;
use Devgeek\BeaconAdmin\Form\UI\Builder\FileUpload;
use Devgeek\BeaconAdmin\Form\UI\Builder\Hidden;
use Devgeek\BeaconAdmin\Form\UI\Builder\KeyValue;
use Devgeek\BeaconAdmin\Form\UI\Builder\MarkdownEditor;
use Devgeek\BeaconAdmin\Form\UI\Builder\MultiSelect;
use Devgeek\BeaconAdmin\Form\UI\Builder\PasswordInput;
use Devgeek\BeaconAdmin\Form\UI\Builder\Repeater;
use Devgeek\BeaconAdmin\Form\UI\Builder\RichEditor;
use Devgeek\BeaconAdmin\Form\UI\Builder\SearchableSelect;
use Devgeek\BeaconAdmin\Form\UI\Builder\Select;
use Devgeek\BeaconAdmin\Form\UI\Builder\TagsInput;
use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Form\UI\Builder\TimePicker;
use Devgeek\BeaconAdmin\Form\UI\Builder\Toggle;
use Devgeek\BeaconAdmin\Form\UI\FormType\PasswordState;
use Devgeek\BeaconAdmin\Form\UI\FormType\SchemaForm;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

// @mago-expect lint:too-many-methods
final class SchemaFormTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return SchemaFormKernel::class;
    }

    /** @throws \Throwable */
    public function testInvalidUploadReferencesUseTheCurrentLocale(): void
    {
        $translator = static::getContainer()->get('translator');
        static::assertInstanceOf(LocaleAwareInterface::class, $translator);
        $schema = Schema::make()
            ->components([FileUpload::make('attachment')->target(new UploadTarget('upload', 'attachment'))])
            ->toDefinition();

        $messages = [
            'en' => 'Invalid upload references.',
            'fr' => 'Les références des fichiers téléversés sont invalides.',
        ];
        foreach ($messages as $locale => $message) {
            $translator->setLocale($locale);
            $token = $this->token();
            $form = $this->compiler()->create($schema);
            $form->submit(['_token' => $token, 'attachment' => 'invalid']);
            static::assertFalse($form->isValid());
            $errors = $form->getErrors();
            static::assertCount(1, $errors);
            static::assertStringContainsString($message, (string) $errors);
        }
    }

    /** @throws \Throwable */
    public function testRelationshipsRecheckSubmittedIds(): void
    {
        $source = new Relationship('/related', static fn (string $key): ?string => in_array(
            $key,
            ['2', '7'],
            strict: true
        )
                ? 'Visible'
                : null);
        $schema = Schema::make()
            ->components([
                Select::make('owner')->relationship($source),
                MultiSelect::make('tags')->relationship($source),
            ])
            ->toDefinition();
        $token = $this->token();
        $form = $this->compiler()->create($schema, ['owner' => '2']);
        $form->submit(['_token' => $token, 'owner' => '7', 'tags' => ['2', '7']]);
        static::assertTrue($form->isValid(), (string) $form->getErrors(deep: true));
        static::assertSame('7', $form->get('owner')->getData());
        static::assertSame(['2', '7'], $form->get('tags')->getData());
        $forged = $this->compiler()->create($schema);
        $forged->submit(['_token' => $token, 'owner' => '9', 'tags' => ['2', '9']]);
        static::assertFalse($forged->get('owner')->isValid());
        static::assertFalse($forged->get('tags')->isValid());
    }

    /** @throws \Throwable */
    public function testNestedPasswordsAreRemovedFromLiveStateWithoutReindexingRows(): void
    {
        $schema = Schema::make()
            ->statePath('profile')
            ->components([
                PasswordInput::make('secret'),
                Repeater::make('users')->schema(TextInput::make('name'), PasswordInput::make('credential')),
            ])
            ->toDefinition();
        $token = bin2hex(random_bytes(8));
        $value = bin2hex(random_bytes(8));
        $input = [
            '_token' => $token,
            'profile' => [
                'secret' => $value,
                'users' => [
                    4 => ['name' => 'First', 'credential' => 'one'],
                    8 => ['name' => 'Second', 'credential' => 'two'],
                ],
            ],
        ];
        static::assertSame(
            [
                '_token' => $token,
                'profile' => [
                    'secret' => '',
                    'users' => [
                        4 => ['name' => 'First', 'credential' => ''],
                        8 => ['name' => 'Second', 'credential' => ''],
                    ],
                ],
            ],
            PasswordState::clear($schema, $input)
        );
    }

    /** @throws \Throwable */
    public function testExtendedInputsMapToModelValues(): void
    {
        $options = ['One' => 'one', 'Two' => 'two'];
        $schema = Schema::make()
            ->components([
                PasswordInput::make('secret'),
                DecimalInput::make('amount'),
                Toggle::make('enabled'),
                CheckboxList::make('choices')->options($options),
                MultiSelect::make('many')->options($options),
                SearchableSelect::make('single')->options($options),
                DateTimePicker::make('starts'),
                TimePicker::make('ends'),
                ColorPicker::make('color'),
                TagsInput::make('tags'),
                KeyValue::make('attributes'),
                Hidden::make('hidden'),
                TextInput::make('fixed')->readOnly(),
                TextInput::make('example')->default('Initial'),
                RichEditor::make('html'),
                MarkdownEditor::make('notes'),
            ])
            ->toDefinition();
        $token = $this->token();
        $form = $this->compiler()->create($schema, ['fixed' => 'original']);
        $value = bin2hex(random_bytes(8));
        static::assertSame('Initial', $form->get('example')->getData());
        $form->submit([
            '_token' => $token,
            'secret' => $value,
            'amount' => '9007199254740993.1250',
            'enabled' => '1',
            'choices' => ['one'],
            'many' => ['two'],
            'single' => 'one',
            'starts' => '2026-02-01T10:00',
            'ends' => '11:00',
            'color' => '#009900',
            'tags' => 'red, blue, red, 0',
            'attributes' => [['key' => 'sku', 'value' => '104']],
            'hidden' => 'value',
            'fixed' => 'forged',
            'html' => '<b>Hi</b><script>bad()</script>',
            'notes' => '**Hi**',
        ]);
        static::assertTrue($form->isValid(), (string) $form->getErrors(deep: true));
        $expectedValues = [
            'fixed' => 'original',
            'secret' => $value,
            'amount' => '9007199254740993.1250',
            'enabled' => true,
            'choices' => ['one'],
            'many' => ['two'],
            'single' => 'one',
            'tags' => ['red', 'blue', '0'],
            'starts' => '2026-02-01 10:00',
            'ends' => '11:00',
            'color' => '#009900',
            'attributes' => [['key' => 'sku', 'value' => '104']],
            'hidden' => 'value',
            'html' => '<b>Hi</b>',
            'notes' => '**Hi**',
        ];
        foreach ($expectedValues as $field => $value) {
            static::assertSame($value, $form->get($field)->getData(), $field);
        }

        $schema = Schema::make()
            ->components([DecimalInput::make('amount')])
            ->toDefinition();
        foreach ([
            '0,000000000000000001' => '0.000000000000000001',
            '1.25e-20' => '1.25e-20',
            '1,2,3' => null,
            '12 apples' => null,
        ] as $input => $expected) {
            $form = $this->compiler()->create($schema, []);
            $form->submit(['_token' => $this->token(), 'amount' => $input]);
            static::assertSame(null !== $expected, $form->isValid(), $input);
            if (null !== $expected) {
                static::assertSame($expected, $form->get('amount')->getData());
            }
        }
    }

    /** @throws \Throwable */
    public function testRebuildsDependentOptionsAndPreservesRepeaterKeys(): void
    {
        $schema = Schema::make()
            ->components([
                Select::make('country')->options(['Canada' => 'ca', 'United States' => 'us']),
                Select::make('province')->dependsOn(
                    'country',
                    /** @return array<string, string> */
                    static fn (mixed $country): array => match ($country) {
                        'ca' => ['Quebec' => 'qc'],
                        'us' => ['Maine' => 'me'],
                        default => []
                    }
                ),
                EmailInput::make('email')->required(),
                Repeater::make('contacts')->schema(TextInput::make('name')->required()),
            ])
            ->toDefinition();
        $input = [
            'country' => 'us',
            'province' => 'me',
            'email' => 'invalid',
            'contacts' => ['row-b' => ['name' => 'B'], 'row-a' => ['name' => 'A']],
            '_token' => $this->token(),
        ];

        $form = $this->compiler()->create($schema, [
            'country' => 'ca',
            'province' => 'qc',
            'contacts' => ['row-a' => ['name' => 'A'], 'row-b' => ['name' => 'B']],
        ]);
        $form->submit($input);
        static::assertFalse($form->isValid());
        static::assertCount(1, $form->get('email')->getErrors());
        static::assertSame('me', $form->get('province')->getData());
        /** @var array<string, mixed> $contacts */
        $contacts = $form->get('contacts')->getData();
        static::assertSame(['row-b', 'row-a'], array_keys($contacts));

        $input['email'] = 'person@example.test';
        $form = $this->compiler()->create($schema);
        $form->submit($input);
        static::assertTrue($form->isValid());
    }

    /** @throws \Throwable */
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testRepeaterKeepsErrorsOnTheirRowsAndPersistsTheValidOrder(): void
    {
        $schema = Schema::make()
            ->components([
                Repeater::make('contacts')->schema(TextInput::make('name')->required()),
            ])
            ->toDefinition();
        $initial = ['contacts' => ['first' => ['name' => 'First'], 'removed' => ['name' => 'Remove']]];
        $input = [
            'contacts' => ['added' => ['name' => ''], 'first' => ['name' => 'First']],
            '_token' => $this->token(),
        ];
        $form = $this->compiler()->create($schema, $initial);
        $form->submit($input);
        $rows = $form->get('contacts');

        static::assertFalse($form->isValid());
        static::assertCount(1, $rows->get('added')->get('name')->getErrors());
        static::assertCount(0, $rows->get('first')->get('name')->getErrors());
        static::assertFalse($rows->has('removed'));

        $input['contacts']['added']['name'] = 'Added';
        $form = $this->compiler()->create($schema, $initial);
        $form->submit($input);
        static::assertTrue($form->isValid());
        /** @var array<string, array{name: string}> $submitted */
        $submitted = $form->get('contacts')->getData();

        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE contact (row_key TEXT PRIMARY KEY, name TEXT, position INTEGER)');
        $position = 0;
        foreach ($submitted as $key => $row) {
            $connection->insert('contact', ['row_key' => $key, 'name' => $row['name'], 'position' => $position++]);
        }

        static::assertSame(
            ['added' => 'Added', 'first' => 'First'],
            $connection->fetchAllKeyValue('SELECT row_key, name FROM contact ORDER BY position')
        );
    }

    /** @throws \Throwable */
    public function testFormThemeRendersRepeaterControlsAndHiddenToken(): void
    {
        $this->token();
        $schema = Schema::make()
            ->components([
                Repeater::make('contacts')->schema(TextInput::make('name')->required()),
            ])
            ->toDefinition();
        $form = $this->compiler()->create($schema, ['contacts' => ['row-a' => ['name' => 'Alice']]]);
        $twig = self::getContainer()->get(Environment::class);
        static::assertInstanceOf(Environment::class, $twig);
        $html = $twig->render('@BeaconAdmin/form/fields.html.twig', ['form' => $form->createView()]);

        static::assertStringContainsString('name="data[contacts][row-a][name]"', $html);
        static::assertStringContainsString('name="data[_token]"', $html);
        static::assertStringContainsString('data-beacon-row="__name__"', $html);
        static::assertStringContainsString('Add row', $html);
    }

    /** @throws \Throwable */
    public function testRejectsWrongChoiceAndMissingCsrf(): void
    {
        $schema = Schema::make()
            ->components([
                Select::make('choice')->options(['Valid' => 'valid']),
            ])
            ->toDefinition();

        $form = $this->compiler()->create($schema);
        $form->submit(['choice' => 'forged']);
        static::assertFalse($form->isValid());
        static::assertCount(1, $form->get('choice')->getErrors());
        static::assertCount(1, $form->getErrors());
    }

    /** @throws \Throwable */
    private function compiler(): SchemaForm
    {
        $service = self::getContainer()->get(SchemaForm::class);
        self::assertInstanceOf(SchemaForm::class, $service);

        return $service;
    }

    /** @throws \Throwable */
    private function token(): string
    {
        $stack = self::getContainer()->get(RequestStack::class);
        self::assertInstanceOf(RequestStack::class, $stack);
        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack->push($request);
        $tokens = self::getContainer()->get(CsrfTokenManagerInterface::class);
        self::assertInstanceOf(CsrfTokenManagerInterface::class, $tokens);

        return $tokens->getToken('data')->getValue();
    }
}
