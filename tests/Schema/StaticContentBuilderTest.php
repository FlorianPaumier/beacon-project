<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\CalloutDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\CalloutStatus;
use Devgeek\BeaconAdmin\Schema\Domain\EmptyStateDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\IconDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ImageDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ListDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TextDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TextSize;
use Devgeek\BeaconAdmin\Schema\Domain\TextWeight;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Callout;
use Devgeek\BeaconAdmin\Schema\UI\Builder\EmptyState;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Icon;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Image;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Schema\UI\Builder\UnorderedList;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use PHPUnit\Framework\TestCase;

final class StaticContentBuilderTest extends TestCase
{
    /** @throws \Throwable */
    public function testCalloutCompilesToADefinition(): void
    {
        $callout = Callout::make('Trial ends')
            ->key('trial')
            ->description(Label::trans('trial.help'))
            ->status(CalloutStatus::Warning)
            ->color('danger')
            ->icon('lucide:alert')
            ->controls([Group::make()->key('c')])
            ->footer([Group::make()->key('f')]);
        $definition = $callout->toDefinition();

        static::assertInstanceOf(CalloutDefinition::class, $definition);
        static::assertSame('trial', $definition->key()->value);
        static::assertEquals(Label::literal('Trial ends'), $definition->heading);
        static::assertEquals(Label::trans('trial.help'), $definition->description);
        static::assertSame(CalloutStatus::Warning, $definition->status);
        static::assertSame(Color::Danger, $definition->color);
        static::assertSame('lucide:alert', $definition->icon);
        static::assertCount(1, $definition->slots()->header);
        static::assertCount(1, $definition->slots()->footer);
        static::assertSame(CalloutStatus::Warning, $callout->getStatus());
        static::assertSame(Color::Danger, $callout->getColor());
        static::assertSame('lucide:alert', $callout->getIcon());
        static::assertSame('callout', Callout::make()->toDefinition()->key()->value);
        static::assertSame(CalloutStatus::Info, Callout::make()->getStatus());
    }

    /** @throws \Throwable */
    public function testCalloutStatusColors(): void
    {
        static::assertSame(Color::Info, CalloutStatus::Info->color());
        static::assertSame(Color::Success, CalloutStatus::Success->color());
        static::assertSame(Color::Warning, CalloutStatus::Warning->color());
        static::assertSame(Color::Danger, CalloutStatus::Danger->color());
    }

    /** @throws \Throwable */
    public function testAnUnknownCalloutColorIsRefused(): void
    {
        $this->expectException(\ValueError::class);

        Callout::make()->color('pink');
    }

    /** @throws \Throwable */
    public function testEmptyStateCompilesToADefinition(): void
    {
        $empty = EmptyState::make('No projects')
            ->key('none')
            ->description('Create one')
            ->icon('lucide:folder')
            ->compact()
            ->contained(false)
            ->hidden();
        $definition = $empty->toDefinition();

        static::assertInstanceOf(EmptyStateDefinition::class, $definition);
        static::assertEquals(Label::literal('No projects'), $definition->heading);
        static::assertEquals(Label::literal('Create one'), $definition->description);
        static::assertSame('lucide:folder', $definition->icon);
        static::assertTrue($definition->compact);
        static::assertFalse($definition->contained);
        static::assertTrue($definition->visibility()->hidden);
        static::assertTrue($empty->isCompact());
        static::assertFalse($empty->isContained());
        static::assertSame('lucide:folder', $empty->getIcon());
        static::assertEquals(Label::literal('Create one'), $empty->getDescription());
        static::assertEquals(Label::literal('No projects'), $empty->getHeading());
        static::assertSame('empty-state', EmptyState::make('x')->toDefinition()->key()->value);
    }

    /** @throws \Throwable */
    public function testTextCompilesToADefinition(): void
    {
        $text = Text::make('Hello')
            ->key('hi')
            ->color('success')
            ->weight(TextWeight::Bold)
            ->size(TextSize::Large)
            ->badge();
        $definition = $text->toDefinition();

        static::assertInstanceOf(TextDefinition::class, $definition);
        static::assertEquals(Label::literal('Hello'), $definition->content);
        static::assertSame(Color::Success, $definition->color);
        static::assertSame(TextWeight::Bold, $definition->weight);
        static::assertSame(TextSize::Large, $definition->size);
        static::assertTrue($definition->badge);
        static::assertTrue($text->isBadge());
        static::assertSame(TextWeight::Bold, $text->getWeight());
        static::assertSame(TextSize::Large, $text->getSize());
        static::assertSame(Color::Success, $text->getColor());
        static::assertEquals(Label::literal('Hello'), $text->getContent());
        static::assertSame('text', Text::make()->toDefinition()->key()->value);
    }

    /** @throws \Throwable */
    public function testIconCompilesToADefinition(): void
    {
        $icon = Icon::make('lucide:check')->key('ok')->label('Done');
        $definition = $icon->toDefinition();

        static::assertInstanceOf(IconDefinition::class, $definition);
        static::assertSame('lucide:check', $definition->name);
        static::assertEquals(Label::literal('Done'), $definition->label);
        static::assertSame('lucide:check', $icon->getName());
        static::assertEquals(Label::literal('Done'), $icon->getLabel());
        static::assertSame('icon', Icon::make('x')->toDefinition()->key()->value);
    }

    /** @throws \Throwable */
    public function testImageCompilesToADefinition(): void
    {
        $image = Image::make('/logo.svg', 'Company logo')->key('logo')->size('4rem');
        $definition = $image->toDefinition();

        static::assertInstanceOf(ImageDefinition::class, $definition);
        static::assertSame('/logo.svg', $definition->url);
        static::assertEquals(Label::literal('Company logo'), $definition->alt);
        static::assertSame('4rem', $definition->size);
        static::assertSame('/logo.svg', $image->getUrl());
        static::assertEquals(Label::literal('Company logo'), $image->getAlt());
        static::assertSame('4rem', $image->getSize());
        static::assertSame('image', Image::make('/a.png', 'A')->toDefinition()->key()->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsafeSizes(): iterable
    {
        yield 'style injection' => ['4rem; background:url(x)'];
        yield 'function' => ['calc(1px)'];
        yield 'no unit' => ['40'];
        yield 'empty' => [''];
    }

    /** @throws \Throwable */
    #[\PHPUnit\Framework\Attributes\DataProvider('unsafeSizes')]
    public function testAnUnsafeImageSizeIsRefused(string $size): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Image::make('/a.png', 'A')->size($size)->toDefinition();
    }

    /** @throws \Throwable */
    public function testListCompilesToADefinition(): void
    {
        $list = UnorderedList::make(['One', Label::trans('two')])->key('items')->schema([Group::make()->key('g')]);
        $definition = $list->toDefinition();

        static::assertInstanceOf(ListDefinition::class, $definition);
        static::assertEquals([Label::literal('One'), Label::trans('two')], $definition->items);
        static::assertCount(1, $definition->slots()->default);
        static::assertEquals([Label::literal('One'), Label::trans('two')], $list->getItems());
        static::assertSame('list', UnorderedList::make()->toDefinition()->key()->value);
    }
}
