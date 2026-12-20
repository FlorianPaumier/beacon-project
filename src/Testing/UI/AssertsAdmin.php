<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Testing\UI;

use Symfony\UX\LiveComponent\Test\TestLiveComponent;

/** @api */
trait AssertsAdmin
{
    /** @param array<string,mixed> $values */
    protected function submitAdminAction(
        TestLiveComponent $page,
        string $name,
        array $values = [],
        ?string $key = null
    ): void {
        $page->call('openAction', ['name' => $name, 'recordKey' => $key]);
        // @mago-expect analysis:mixed-assignment
        foreach ($values as $field => $value) {
            $page->set('actionData.'.$field, $value);
        }
        $page->call('submitAction');
    }

    /**
     * @throws \PHPUnit\Framework\ExpectationFailedException
     */
    protected function assertAdminText(TestLiveComponent $page, string $text): void
    {
        \PHPUnit\Framework\Assert::assertStringContainsString(
            $text,
            html_entity_decode(strip_tags($page->render()->toString()))
        );
    }

    /** @throws \PHPUnit\Framework\ExpectationFailedException */
    protected function assertAdminField(TestLiveComponent $page, string $field, string $value): void
    {
        \PHPUnit\Framework\Assert::assertSame($value, $page->component()->actionData[$field] ?? null);
    }

    /** @throws \PHPUnit\Framework\ExpectationFailedException */
    protected function assertAdminUnread(
        \Devgeek\BeaconAdmin\Notification\Application\Port\InboxReader $inbox,
        int $count
    ): void {
        \PHPUnit\Framework\Assert::assertSame($count, $inbox->unread());
    }

    /**
     * @param array<int,string> $errors
     *
     * @throws \PHPUnit\Framework\ExpectationFailedException
     */
    protected function assertImportError(array $errors, int $row, string $message): void
    {
        \PHPUnit\Framework\Assert::assertSame($message, $errors[$row] ?? null);
    }

    /** @param array<string,string> $filters */
    protected function filterAdminTable(TestLiveComponent $page, array $filters, string $search = ''): void
    {
        $page->set('tableFilters', $filters)->set('tableSearch', $search)->call('applyTableFilters');
    }

    /** @param list<string> $keys */
    protected function runAdminBulk(TestLiveComponent $page, string $action, array $keys): void
    {
        $page->set('tableSelected', $keys)->call('runTableBulkAction', ['key' => $action]);
    }
}
