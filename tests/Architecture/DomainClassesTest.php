<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class DomainClassesTest extends TestCase
{
    /**
     * @throws \PHPUnit\Framework\AssertionFailedError
     * @throws \PHPUnit\Framework\ExpectationFailedException
     * @throws \ReflectionException
     */
    public function testDomainClassesAreFinalAndReadonly(): void
    {
        $source = \dirname(__DIR__, levels: 2).'/src/';
        $files = new \RegexIterator(
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source)),
            pattern: '#/src/[^/]+/Domain/(.*/)?[^./][^/]*\.php$#',
        );
        $checked = 0;

        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            $relative = substr($file->getPathname(), \strlen($source), length: -4);
            $name = 'Devgeek\\BeaconAdmin\\'.str_replace(search: '/', replace: '\\', subject: $relative);
            ++$checked;

            if (interface_exists($name) || trait_exists($name) || enum_exists($name)) {
                continue;
            }

            if (!class_exists($name)) {
                static::fail($name.' cannot be loaded.');
            }

            $class = new \ReflectionClass($name);

            // Exceptions cannot be readonly: \Exception is not.
            if ($class->isSubclassOf(\Throwable::class)) {
                continue;
            }

            static::assertTrue($class->isFinal() && $class->isReadOnly(), $name.' must be final readonly.');
        }

        static::assertGreaterThan(0, $checked);
    }
}
