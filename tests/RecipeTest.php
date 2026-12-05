<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests;

use Devgeek\BeaconAdmin\BeaconAdminBundle;
use PHPUnit\Framework\TestCase;

/** The unpublished Flex recipe must keep matching the package. */
final class RecipeTest extends TestCase
{
    private const string DIRECTORY = __DIR__.'/../recipe/devgeek/beacon-admin/0.3';

    /**
     * @return array{bundles: array<string, list<string>>, 'copy-from-recipe': array<string, string>}
     *
     * @throws \Throwable
     */
    private static function manifest(): array
    {
        $json = file_get_contents(self::DIRECTORY.'/manifest.json');
        static::assertIsString($json);

        /** @var array{bundles: array<string, list<string>>, 'copy-from-recipe': array<string, string>} $manifest */
        // @mago-expect lint:inline-variable-return
        $manifest = json_decode($json, associative: true, flags: \JSON_THROW_ON_ERROR);

        return $manifest;
    }

    /** @throws \Throwable */
    public function testItRegistersTheBundleForEveryEnvironment(): void
    {
        static::assertSame([BeaconAdminBundle::class => ['all']], self::manifest()['bundles']);
        static::assertTrue(class_exists(BeaconAdminBundle::class));
    }

    /** @throws \Throwable */
    public function testItCopiesAnExistingConfigurationFileForTheBundleAlias(): void
    {
        static::assertSame(['config/' => '%CONFIG_DIR%/'], self::manifest()['copy-from-recipe']);

        $file = self::DIRECTORY.'/config/packages/beacon_admin.yaml';
        static::assertFileExists($file);
        static::assertStringStartsWith('beacon_admin:', (string) file_get_contents($file));
    }

    /** @throws \Throwable */
    public function testItAddsNoRouteBecauseNoPageExists(): void
    {
        static::assertDirectoryDoesNotExist(self::DIRECTORY.'/config/routes');
        static::assertArrayNotHasKey('routes', self::manifest());
    }

    /** @throws \Throwable */
    public function testEveryOptionTheRecipeMentionsIsAKnownConfigurationKey(): void
    {
        $yaml = (string) file_get_contents(self::DIRECTORY.'/config/packages/beacon_admin.yaml');
        $root = (new BeaconAdminBundle())->getContainerExtension();
        static::assertNotNull($root);
        static::assertSame('beacon_admin', $root->getAlias());

        $mentioned = [];
        preg_match_all('/^\s*#?\s{0,4}([a-z_]+):/m', $yaml, $mentioned);
        $known = ['beacon_admin', 'theme', 'default', 'icons', 'colors', 'closure_services', 'images', 'toasts'];

        // @mago-expect analysis:possibly-undefined-int-array-index
        // @mago-expect analysis:possibly-null-iterator
        foreach ($mentioned[1] as $key) {
            static::assertContains($key, $known, 'Unknown option "'.$key.'" in the recipe configuration.');
        }
    }
}
