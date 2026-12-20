<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Application;

/** @internal */
interface ResourceMetadata
{
    /**
     * @param class-string $entity
     *
     * @return array<string,array{input:string,required:bool,choices:array<string,int|string>}>
     *
     * @throws \Throwable
     */
    public function fields(string $entity): array;
}
