<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Application\Port\UrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Twig\Environment;

// @mago-expect lint:cyclomatic-complexity,kan-defect
final readonly class PanelController
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        private Panels $panels,
        private Authorizer $access,
        private UrlGenerator $urls,
        private Environment $twig,
        private EventDispatcherInterface $events,
        private ?TokenStorageInterface $tokens = null
    ) {
    }

    public function routes(): RouteCollection
    {
        $routes = new RouteCollection();
        foreach ($this->panels->all as $panel) {
            $routes->add(
                $panel->route(),
                new Route(
                    $panel->path.'/{page}/{operation}/{record}',
                    [
                        '_controller' => self::class,
                        'panel' => $panel->key,
                        'page' => null,
                        'operation' => null,
                        'record' => null,
                    ],
                    ['operation' => 'create|view|edit'],
                    methods: ['GET']
                )
            );
        }

        return $routes;
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     * @throws NotFoundHttpException
     * @throws \Twig\Error\LoaderError
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Error\SyntaxError
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     * @throws \UnexpectedValueException
     */
    public function __invoke(
        Request $request,
        string $panel,
        ?string $page,
        ?string $operation,
        ?string $record
    ): Response {
        $current = $this->panels->resolve($panel, $page);
        foreach ($current->plugins as $plugin) {
            $plugin->boot($current);
        }
        $this->events->dispatch($current, 'beacon.panel.enter');
        $term = $current->searchable ? trim(mb_substr($request->query->getString('q'), start: 0, length: 100)) : '';
        if (null === $page && '' === $term && null !== $current->landingPage) {
            $this->panels->resolve($panel, $current->landingPage);

            return new RedirectResponse($this->urls->generate($current->route(), ['page' => $current->landingPage]));
        }
        $layout = $current->layouts[$page ?? ''] ?? new PageLayout();
        $entryPage = null === $page ? null : $current->pages[$page] ?? null;
        $subject = $this->routeSubject($entryPage, $operation, $record);
        if ('view' === $operation && '' !== ($section = $request->query->getString('section'))) {
            $sectionPage = $entryPage?->recordSection($section) ?? throw new NotFoundHttpException();
            if (!$this->access->can($sectionPage->ability, $subject)) {
                throw new NotFoundHttpException();
            }
        }
        [$menu, $results] = $this->navigation($current, $term);
        $dashboard = new DashboardView($this->access)->build(
            $current,
            $entryPage,
            $layout,
            $request->query->getString('filter'),
            $subject,
            $term
        );
        $identity = $this->tokens?->getToken()?->getUser()?->getUserIdentifier();
        $response = new Response($this->twig->render('@BeaconAdmin/panel/shell.html.twig', [
            'panel' => $current,
            'page' => $entryPage,
            'identity' => $identity,
            'preferenceKey' => null === $identity || !$current->preferences
                ? null
                : hash('sha256', $panel."\0".$identity),
            'otherPanels' => $this->otherPanels($current),
            'operation' => $operation,
            'record' => $record,
            'menu' => $menu,
            'term' => $term,
            'results' => $results,
            'layout' => $layout,
        ] + $dashboard));
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $this->events->dispatch($current, 'beacon.panel.rendered');

        return $response;
    }

    /** @return array<string,Panel> */
    private function otherPanels(Panel $current): array
    {
        if (!$current->menu->panelSwitcher) {
            return [];
        }

        return array_filter(
            $this->panels->all,
            fn (Panel $other): bool => $other !== $current && $this->panels->allows($other)
        );
    }

    /**
     * @return array{array<string,Page>, array<string,array<string,SearchHit>>}
     *
     * @throws \InvalidArgumentException
     */
    private function navigation(Panel $current, string $term): array
    {
        $menu = [];
        $results = [];
        $remaining = $current->searchLimit;
        foreach ($current->pages as $entry) {
            if (!$this->access->can($entry->ability, $entry)) {
                continue;
            }
            $menu[$entry->key] = $entry;
            if ('' !== $term && 0 < $remaining) {
                foreach ($entry->search($term, $this->access) as $id => $title) {
                    $url = $this->urls->generate($current->route(), [
                        'page' => $entry->key,
                        'operation' => 'view',
                        'record' => $id,
                    ]);
                    $results[$entry->key][$url] = $title instanceof SearchHit ? $title : new SearchHit($title);
                    if (0 === --$remaining) {
                        break;
                    }
                }
            }
        }

        return [$menu, $results];
    }

    /**
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    private function routeSubject(?Page $entryPage, ?string $operation, ?string $record): ?object
    {
        if (in_array($operation, ['view', 'edit'], strict: true) !== (null !== $record)) {
            throw new NotFoundHttpException();
        }
        $subject = null;
        if (null !== $record) {
            $subject = $entryPage?->subject(
                $record,
                $this->access
            ) ?? throw new NotFoundHttpException();
        }
        $ability = null === $operation ? null : $entryPage?->operationAbility($operation);
        if (null !== $ability && !$this->access->can($ability, $subject ?? $entryPage)) {
            throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException();
        }

        return $subject;
    }
}
