<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Twig\Environment;

final class LiveComponentTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    private const array TABS = [
        ['key' => 'one', 'label' => 'One', 'template' => 'panel.html.twig', 'context' => ['name' => 'Ada']],
        ['key' => 'two', 'label' => 'Two', 'template' => 'panel.html.twig'],
    ];

    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    public function testModalOpensAndCloses(): void
    {
        $modal = $this->createLiveComponent('BeaconAdmin:Modal', [
            'name' => 'edit',
            'title' => 'Edit',
            'template' => 'panel.html.twig',
            'context' => ['name' => 'Ada'],
        ]);

        static::assertStringNotContainsString('<dialog', (string) $modal->render());
        static::assertStringContainsString('Panel for Ada', (string) $modal->call('show')->render());
        static::assertStringNotContainsString('<dialog', (string) $modal->call('close')->render());
        static::assertStringNotContainsString(
            '<dialog',
            (string) $modal->emit('beacon:modal:open', ['name' => 'other'])->render()
        );
        static::assertStringContainsString(
            '<dialog',
            (string) $modal->emit('beacon:modal:open', ['name' => 'edit'])->render()
        );
    }

    /** @throws \Throwable */
    public function testTabsSwitchPanels(): void
    {
        $tabs = $this->createLiveComponent('BeaconAdmin:Tabs', ['tabs' => self::TABS]);

        static::assertStringContainsString('Panel for Ada', (string) $tabs->render());
        static::assertStringContainsString(
            'Panel for nobody',
            (string) $tabs->call('select', ['key' => 'two'])->render()
        );
    }

    public function testUnknownTabIsRefused(): void
    {
        $tabs = $this->createLiveComponent('BeaconAdmin:Tabs', ['tabs' => self::TABS]);

        $this->expectException(BadRequestHttpException::class);
        $tabs->call('select', ['key' => 'three']);
    }

    /** @throws \Throwable */
    public function testToastsArePushedEscapedAndDismissed(): void
    {
        $toasts = $this->createLiveComponent('BeaconAdmin:Toasts', [
            'initial' => [['message' => 'Saved', 'color' => 'success']],
        ]);
        $toasts->emit('beacon:toast', ['message' => '<script>x</script>', 'color' => '"><b>']);
        $html = (string) $toasts->render();

        static::assertStringContainsString('bk-color-success', $html);
        static::assertStringContainsString('bk-color-info', $html);
        static::assertStringContainsString('&lt;script&gt;', $html);
        static::assertStringNotContainsString('<script>', $html);
        static::assertStringNotContainsString(
            'Saved',
            $toasts->call('dismiss', ['id' => 1])->render()->crawler()->text()
        );
    }

    /** @throws \Throwable */
    public function testOnlyTheThreeNewestToastsStayByDefault(): void
    {
        $initial = [['message' => 'first'], ['message' => 'second'], ['message' => 'third'], ['message' => 'fourth']];
        $html = (string) $this->createLiveComponent('BeaconAdmin:Toasts', ['initial' => $initial])->render();

        static::assertStringNotContainsString('first', $html);
        static::assertStringContainsString('second', $html);
        static::assertStringContainsString('fourth', $html);
    }

    /** @throws \Throwable */
    public function testToastLimitIsConfigurable(): void
    {
        static::bootKernel(['environment' => 'onetoast']);
        $toasts = $this->createLiveComponent('BeaconAdmin:Toasts', ['initial' => [['message' => 'older']]]);
        $html = (string) $toasts->emit('beacon:toast', ['message' => 'newer'])->render();

        static::assertStringNotContainsString('older', $html);
        static::assertStringContainsString('newer', $html);
    }

    /**
     * Outside test mode, only a request no other site can forge runs an action.
     *
     * @throws \Throwable
     */
    public function testActionNeedsTheAjaxHeader(): void
    {
        /** @var Environment $twig */
        $twig = static::getContainer()->get('twig');
        $kernel = new TestKernel('nontest', false);

        try {
            $html = $twig->createTemplate("{{ component('BeaconAdmin:Modal', {title: 'T'}) }}")->render();
            $found = [];
            preg_match('/data-live-props-value="([^"]*)"/', $html, $found);
            /** @var array<string, mixed> $props */
            $props = json_decode(html_entity_decode($found[1] ?? ''), associative: true, flags: \JSON_THROW_ON_ERROR);
            $data = ['data' => json_encode(
                ['props' => $props, 'updated' => new \stdClass(), 'args' => new \stdClass()],
                \JSON_THROW_ON_ERROR
            )];
            $accept = ['HTTP_ACCEPT' => 'application/vnd.live-component+html'];
            $url = '/admin/_components/BeaconAdmin:Modal/show';

            $forged = $kernel->handle(Request::create($url, 'POST', $data, server: $accept));
            $genuine = $kernel->handle(Request::create(
                $url,
                'POST',
                $data,
                server: $accept + ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']
            ));

            static::assertGreaterThanOrEqual(400, $forged->getStatusCode());
            static::assertSame(200, $genuine->getStatusCode(), (string) $genuine->getContent());
        } finally {
            $kernel->shutdown();
        }
    }
}
