<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\UX\Icons\UXIconsBundle;
use Twig\Environment;

final class IconFallbackTest extends KernelTestCase
{
    /** @param array<array-key, mixed> $options */
    #[\Override]
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new class('test', true) extends TestKernel {
            #[\Override]
            public function registerBundles(): iterable
            {
                foreach (parent::registerBundles() as $bundle) {
                    if ($bundle instanceof UXIconsBundle) {
                        continue;
                    }

                    yield $bundle;
                }
            }
        };
    }

    /** @throws \Throwable */
    public function testNamedAndImageIconsRenderWithoutUxIcons(): void
    {
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);
        static::assertSame('', trim($twig->createTemplate('<twig:BeaconAdmin:Icon name="heroicons:check" />')->render()));
        $image = $twig->createTemplate('<twig:BeaconAdmin:Icon :icon="icon" />')->render([
            'icon' => Icon::image('/icon.svg', 'Icon'),
        ]);
        static::assertStringContainsString('src="/icon.svg"', $image);
        static::assertStringContainsString('alt="Icon"', $image);
    }
}
