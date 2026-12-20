<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Tests\Support\PageKernel;
use Devgeek\BeaconAdmin\Tests\Support\SchemaPage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

// @mago-expect lint:too-many-methods
final class SchemaHostTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return PageKernel::class;
    }

    private function page(): TestLiveComponent
    {
        return $this->createLiveComponent('SchemaPage', []);
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws \Throwable
     */
    private function stateOf(TestLiveComponent $page): array
    {
        $component = $page->component();
        static::assertInstanceOf(SchemaPage::class, $component);

        return $component->state;
    }

    /**
     * The values under "data".
     *
     * @return array<array-key, mixed>
     *
     * @throws \Throwable
     */
    private function data(TestLiveComponent $page): array
    {
        $state = $this->stateOf($page);
        static::assertArrayHasKey('data', $state);
        // @mago-expect analysis:mixed-assignment
        // @mago-expect analysis:possibly-undefined-string-array-index
        $data = $state['data'];
        static::assertIsArray($data);

        return $data;
    }

    /** @throws \Throwable */
    private function field(TestLiveComponent $page, string $name): mixed
    {
        $data = $this->data($page);
        static::assertArrayHasKey($name, $data);

        // @mago-expect analysis:possibly-undefined-string-array-index
        return $data[$name];
    }

    /** @throws \Throwable */
    public function testMountFillsTheStateFromTheSourceThenTheDefaults(): void
    {
        static::assertSame(
            [
                'name' => 'Grace',
                'slug' => 'edit:',
                'frozen' => 'from the record',
                'tags' => [],
                'show' => '',
                'comment' => 'hidden by default',
                'price' => 10,
                'perk' => 'gift',
            ],
            $this->data($this->page())
        );
    }

    /** @throws \Throwable */
    public function testAValidWriteIsKept(): void
    {
        $page = $this->page();
        $page->set('state.data.name', 'Ada');
        $page->render();

        static::assertSame('Ada', $this->field($page, 'name'));
    }

    /** @throws \Throwable */
    public function testADisabledValueCannotBeWritten(): void
    {
        $page = $this->page();
        $page->set('state.data.frozen', 'hacked');
        $page->render();

        static::assertSame('from the record', $this->field($page, 'frozen'));
    }

    /** @return iterable<string, array{string, mixed}> */
    public static function forgedWrites(): iterable
    {
        yield 'unknown root' => ['state', ['evil' => 1]];
        yield 'unknown leaf' => ['state.data.evil', 'x'];
        yield 'unknown nested' => ['state.evil.deeper', 'x'];
        yield 'a whole forged tree' => [
            'state',
            ['data' => ['name' => 'x'], 'template' => 'frozen.html.twig', 'class' => 'Evil'],
        ];
        yield 'a container as scalar' => ['state', ['data' => 'x']];
    }

    #[DataProvider('forgedWrites')]
    public function testAForgedStatePathIsRefused(string $path, mixed $value): void
    {
        $page = $this->page();

        $this->expectException(BadRequestHttpException::class);
        $page->set($path, $value);
        $page->render();
    }

    public function testNothingButTheStateIsWritable(): void
    {
        // The hydrator refuses an update to a prop that is not declared writable.
        $page = $this->page();

        $this->expectException(\Throwable::class);
        $page->set('operation', 'create');
        $page->render();
    }

    /** @throws \Throwable */
    public function testHiddenValuesAreLeftOutOfTheSubmittedData(): void
    {
        $page = $this->page();
        $page->call('save');

        static::assertSame(
            ['name' => 'Grace', 'slug' => 'edit:', 'tags' => [], 'show' => ''],
            $this->saved($page)
        );

        $page->set('state.data.show', 'yes');
        $page->call('save');

        static::assertArrayHasKey('comment', $this->saved($page));
        static::assertArrayHasKey('perk', $this->saved($page), 'A field shown by a state rule is submitted.');
        static::assertArrayNotHasKey(
            'price',
            $this->saved($page),
            'A field under a disabled container is never submitted.'
        );
    }

    /** @throws \Throwable */
    public function testAValueUnderADisabledContainerCannotBeWritten(): void
    {
        $page = $this->page();
        $page->set('state.data.price', 0);
        $page->render();

        static::assertSame(10, $this->field($page, 'price'));
    }

    /** @return iterable<string, array{string}> */
    public static function lockedKeys(): iterable
    {
        yield 'a disabled container' => ['pricing'];
        yield 'a field under a disabled container' => ['pricing.price'];
        yield 'a field hidden by a state rule' => ['vip.perk'];
    }

    #[DataProvider('lockedKeys')]
    public function testAComponentLockedByAnAncestorOrAStateRuleIsRefused(string $key): void
    {
        $page = $this->page();

        $this->expectException(AccessDeniedHttpException::class);
        $page->call('open', ['key' => $key]);
    }

    /** @throws \Throwable */
    public function testTheTemplateRendersWithTheStateAndTheOperation(): void
    {
        $page = $this->page();
        $html = (string) $page->render();

        static::assertStringContainsString('Shown on edit', $html);
        static::assertStringNotContainsString('Shown with show', $html);

        $page->set('state.data.show', 'yes');
        static::assertStringContainsString('Shown with show', (string) $page->render());
        static::assertStringNotContainsString(
            'Shown on edit',
            (string) $this->createLiveComponent('SchemaPage', ['operation' => 'create'])->render()
        );
    }

    /** @throws \Throwable */
    public function testHooksSeeTheOperationOfTheSchema(): void
    {
        static::assertSame('edit:', $this->field($this->page(), 'slug'));
        static::assertSame('create:', $this->field($this->createLiveComponent('SchemaPage', [
            'operation' => 'create',
        ]), 'slug'));
    }

    /** @throws \Throwable */
    public function testAnActionLocatesAComponentOfTheRebuiltTree(): void
    {
        $page = $this->page();
        $page->call('open', ['key' => 'name']);

        $component = $page->component();
        static::assertInstanceOf(SchemaPage::class, $component);
        static::assertSame('name', $component->opened);
    }

    /** @return iterable<string, array{string, string}> */
    public static function forgedKeys(): iterable
    {
        yield 'unknown' => ['nothing', 'product'];
        yield 'wrapped in its parent twice' => ['extra.extra', 'product'];
        yield 'markup' => ['<script>', 'product'];
        yield 'empty' => ['', 'product'];
        yield 'unknown schema' => ['name', 'other'];
    }

    #[DataProvider('forgedKeys')]
    public function testAnUnknownKeyIsRefused(string $key, string $schema): void
    {
        $page = $this->page();

        $this->expectException(NotFoundHttpException::class);
        $page->call('open', ['key' => $key, 'schema' => $schema]);
    }

    public function testAHiddenComponentIsRefused(): void
    {
        $page = $this->page();

        $this->expectException(AccessDeniedHttpException::class);
        $page->call('open', ['key' => 'extra.comment']);
    }

    public function testADisabledComponentIsRefused(): void
    {
        $page = $this->page();

        $this->expectException(AccessDeniedHttpException::class);
        $page->call('open', ['key' => 'frozen']);
    }

    /** @throws \Throwable */
    public function testAHiddenComponentOpensOnceItsConditionHolds(): void
    {
        $page = $this->page();
        $page->set('state.data.show', 'yes');
        $page->call('open', ['key' => 'extra.comment']);

        $component = $page->component();
        static::assertInstanceOf(SchemaPage::class, $component);
        static::assertSame('extra.comment', $component->opened);
    }

    /**
     * The values of the last save().
     *
     * @return array<array-key, mixed>
     *
     * @throws \Throwable
     */
    private function saved(TestLiveComponent $page): array
    {
        $component = $page->component();
        static::assertInstanceOf(SchemaPage::class, $component);

        // @mago-expect analysis:mixed-assignment
        $saved = json_decode($component->saved, associative: true, flags: \JSON_THROW_ON_ERROR);
        static::assertIsArray($saved);
        static::assertArrayHasKey('data', $saved);
        // @mago-expect analysis:mixed-assignment
        $data = $saved['data'] ?? null;
        static::assertIsArray($data);

        return $data;
    }
}
