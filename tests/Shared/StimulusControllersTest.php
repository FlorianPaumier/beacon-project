<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\UI\StimulusId;
use PHPUnit\Framework\TestCase;

// @mago-expect lint:kan-defect
final class StimulusControllersTest extends TestCase
{
    private const string PREFIX = '@devgeek/beacon-admin/';

    /**
     * @return array<string, array{main: string, fetch: string, enabled: bool}>
     *
     * @throws \Throwable
     */
    private static function declared(): array
    {
        // @mago-expect analysis:mixed-assignment
        $package = json_decode(
            (string) file_get_contents(__DIR__.'/../../assets/package.json'),
            associative: true,
            flags: \JSON_THROW_ON_ERROR
        );
        static::assertIsArray($package);

        /** @var array{symfony: array{controllers: array<string, array{main: string, fetch: string, enabled: bool}>}} $typed */
        $typed = $package;

        return $typed['symfony']['controllers'];
    }

    /** @throws \Throwable */
    public function testEveryDeclaredControllerHasASourceAndACompiledFile(): void
    {
        static::assertNotEmpty(self::declared());

        foreach (self::declared() as $name => $controller) {
            static::assertFileExists(__DIR__.'/../../assets/dist/controllers/'.$name.'_controller.js', $name);
            static::assertFileExists(__DIR__.'/../../assets/src/controllers/'.$name.'_controller.ts', $name);
            static::assertTrue($controller['enabled'], $name);
            static::assertSame('lazy', $controller['fetch'], $name);
        }
    }

    /** @throws \Throwable */
    public function testEverySourceControllerIsDeclared(): void
    {
        $files = glob(__DIR__.'/../../assets/src/controllers/*_controller.ts');

        foreach (false === $files ? [] : $files as $file) {
            $name = basename($file, suffix: '_controller.ts');

            static::assertArrayHasKey($name, self::declared());
        }
    }

    /** @throws \Throwable */
    public function testStimulusIdsMatchTheDeclaredControllers(): void
    {
        $ids = new \ReflectionClass(StimulusId::class)->getConstants();

        static::assertNotEmpty($ids);

        // @mago-expect analysis:mixed-assignment
        foreach ($ids as $name => $id) {
            static::assertIsString($id, $name);
            static::assertStringStartsWith(self::PREFIX, $id);
            static::assertArrayHasKey(substr($id, \strlen(self::PREFIX)), self::declared(), $name);
        }
    }

    /** @throws \Throwable */
    public function testTemplatesOnlyUseDeclaredControllers(): void
    {
        $used = 0;
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            __DIR__.'/../../templates',
            \FilesystemIterator::SKIP_DOTS
        ));

        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            if (!str_ends_with($file->getFilename(), '.twig') || str_starts_with($file->getFilename(), '.')) {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());
            preg_match_all('/\'(@devgeek\/beacon-admin\/[a-z-]+)\'/', $source, $literals);
            preg_match_all('/StimulusId::([A-Z_]+)/', $source, $constants);

            // @mago-expect analysis:possibly-undefined-int-array-index
            // @mago-expect analysis:possibly-null-iterator
            foreach ($literals[1] as $id) {
                static::assertArrayHasKey(substr($id, \strlen(self::PREFIX)), self::declared(), $file->getFilename());
                ++$used;
            }

            // @mago-expect analysis:possibly-undefined-int-array-index
            // @mago-expect analysis:possibly-null-iterator
            foreach ($constants[1] as $constant) {
                static::assertTrue(\defined(StimulusId::class.'::'.$constant), $file->getFilename());
                ++$used;
            }
        }

        static::assertGreaterThan(0, $used);
    }

    /** @throws \Throwable */
    public function testControllersCleanUpAfterThemselves(): void
    {
        $files = glob(__DIR__.'/../../assets/src/controllers/*_controller.ts');

        foreach (false === $files ? [] : $files as $file) {
            $source = (string) file_get_contents($file);

            if (str_contains($source, 'addEventListener')) {
                static::assertStringContainsString('disconnect()', $source, basename($file));
                static::assertStringContainsString('removeEventListener', $source, basename($file));
            }
        }
    }
}
