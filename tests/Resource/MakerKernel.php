<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Symfony\Bundle\MakerBundle\MakerBundle;

final class MakerKernel extends TestKernel
{
    #[\Override]
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        yield new MakerBundle();
    }
}
