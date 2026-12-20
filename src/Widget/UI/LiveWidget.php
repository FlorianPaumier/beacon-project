<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Widget\UI;

use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Table\UI\Live\TableHost;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('BeaconAdmin:Widget', template: '@BeaconAdmin/widget/live.html.twig')]
class LiveWidget
{
    use DefaultActionTrait;
    use TableHost;

    private bool $controlsFailed = false;

    #[LiveProp]
    public string $filter;

    #[LiveProp]
    public string $panelKey;
    #[LiveProp]
    public string $pageKey;
    #[LiveProp]
    public int $index;

    public function __construct(
        private readonly WidgetProvider $provider
    ) {
    }

    /** @throws \Symfony\Component\HttpKernel\Exception\HttpException */
    private function widget(): Widget
    {
        return $this->provider->resolve($this->panelKey, $this->pageKey, $this->index, $this->filter)['widget'];
    }

    public function tableUrl(LiveProp $prop): LiveProp
    {
        return $prop->withUrl(false);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     * @throws \UnexpectedValueException
     */
    #[\Override]
    protected function table(): Table
    {
        return $this->widget()->table($this->filter);
    }

    /** @throws \Symfony\Component\HttpKernel\Exception\HttpException */
    protected function tableForControls(): ?Table
    {
        $widget = $this->widget();
        try {
            return $widget->table($this->filter);
        } catch (\Throwable) {
            $this->controlsFailed = true;

            return null;
        }
    }

    #[\Override]
    protected function tableRecord(string $key): ?object
    {
        return null;
    }

    /**
     * @return array<string,mixed>
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function view(): array
    {
        ['widget' => $widget, 'panel' => $panel, 'menu' => $menu] = $this->provider->resolve(
            $this->panelKey,
            $this->pageKey,
            $this->index,
            $this->filter
        );
        $refresh = $widget->refresh ?? throw new AccessDeniedHttpException();
        $base = ['panel' => $panel, 'seconds' => $refresh->seconds, 'label' => $widget->label, 'kind' => $widget->kind];
        if ($this->controlsFailed) {
            return $base + ['failed' => true];
        }
        try {
            if ('interactive' === $widget->kind) {
                return $base + ['failed' => false, 'table' => $this->getTableView()];
            }
            $data = $refresh->data([$this->panelKey, $this->pageKey, $this->index, $widget->label, $this->filter], /**
             * @return array<array-key,mixed>
             *
             * @throws \Throwable
             */ fn (): array => $widget->data($this->filter, null));

            return $base + ['failed' => false, 'data' => $data, 'menu' => $menu];
        } catch (\Throwable) {
            return $base + ['failed' => true];
        }
    }
}
