<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Widget\UI;

/** @internal */
interface WidgetProvider
{
    /**
     * @return array{widget:Widget,panel:object,menu:array<string,object>}
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function resolve(string $panelKey, string $pageKey, int $index, string $filter): array;
}
