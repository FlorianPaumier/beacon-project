<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Table;

use Devgeek\BeaconAdmin\Tests\Support\PageKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class TableHostTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return PageKernel::class;
    }

    /** @throws \Throwable */
    public function testTableFiltersAndSortsThroughLiveActions(): void
    {
        $page = $this->createLiveComponent('TablePage');
        $html = $page->render()->toString();
        static::assertStringContainsString('Chair &lt;sample&gt;', $html);
        static::assertStringContainsString('Lighting', $html);
        static::assertStringContainsString('&lt;a&gt;', $html);
        static::assertStringContainsString('bk-copy-btn', $html);

        $page->set('tableFilters.category', 'a');
        $page->call('applyTableFilters');
        $page->call('sortTable', ['key' => 'name']);
        $html = $page->render()->toString();

        static::assertStringContainsString('Desk lamp', $html);
        static::assertStringNotContainsString('Chair', $html);
        static::assertStringContainsString('aria-sort="ascending"', $html);
    }
}
