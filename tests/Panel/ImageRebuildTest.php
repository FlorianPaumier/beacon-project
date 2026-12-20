<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Panel;

use Devgeek\BeaconAdmin\BeaconAdminBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Resource\FileExistenceResource;
use Symfony\Component\Config\Resource\ResourceInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Filesystem\Filesystem;

final class ImageRebuildTest extends TestCase
{
    /** @throws \Throwable */
    public function testOnlyThePresenceOfAMirroredFileIsWatched(): void
    {
        $directory = sys_get_temp_dir().'/beacon-admin-image-watch';
        $file = $directory.'/assets/beacon/images/logo.png';
        $filesystem = new Filesystem();
        $filesystem->dumpFile($file, content: 'host');
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.environment' => 'test',
            'kernel.build_dir' => $directory,
            'kernel.project_dir' => $directory,
        ]));

        try {
            new BeaconAdminBundle()->getContainerExtension()
                ?->load([], $container);
        } finally {
            $filesystem->remove($directory);
        }

        $watched = array_values(array_filter(
            $container->getResources(),
            static fn (ResourceInterface $resource): bool => str_ends_with(
                (string) $resource,
                needle: 'beacon/images/logo.png'
            )
        ));

        // Watching the content too would rebuild the debug container on every save of the image.
        static::assertCount(1, $watched);
        $resource = array_shift($watched);
        static::assertInstanceOf(FileExistenceResource::class, $resource);
        // The file is gone by now, so the container must be rebuilt.
        static::assertFalse($resource->isFresh(time()));
    }
}
