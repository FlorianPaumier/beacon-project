<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Form\Domain\Relationship;
use Devgeek\BeaconAdmin\Resource\Application\RelatedRecords;
use Devgeek\BeaconAdmin\Resource\UI\ResourceActions;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class OrderChoices
{
    private RelatedRecords $orders;
    private RelatedRecords $products;

    public function __construct(private \PDO $db, private Authorizer $access, private CsrfTokenManagerInterface $csrf, private TranslatorInterface $translator)
    {
        $this->orders = new RelatedRecords(new Catalog($db, 'orders'), $access, ['name'], RecordAbility::Update);
        $this->products = new RelatedRecords(new Catalog($db, 'products'), $access, ['name'], RecordAbility::Update);
    }

    public function products(Request $request, string $order): JsonResponse
    {
        if (null === $this->orders->label($order)) {
            throw new AccessDeniedHttpException();
        }

        return new JsonResponse($this->products->page($request->query->getString('q'), max(1, min(10000, $request->query->getInt('page', 1)))));
    }

    public function membership(object $order): array
    {
        $actions = ResourceActions::links('/admin/choices/orders/'.$order->id.'/products', $this->products,
            function (object $record) use ($order): void {
                $this->db->prepare('INSERT OR IGNORE INTO order_products VALUES (?, ?)')->execute([$order->id, $record->id]);
            },
            function (object $record) use ($order): void {
                $this->db->prepare('DELETE FROM order_products WHERE order_id=? AND product_id=?')->execute([$order->id, $record->id]);
            },
        );
        $actions['attach']->label($this->translator->trans('Attach'));
        $actions['detach']->label($this->translator->trans('Detach'));

        return $actions + ['delete' => false, 'view' => false];
    }

    public function field(): Relationship
    {
        return new Relationship('/admin/choices/orders', $this->orders->label(...), createScope: $this->access->can(RecordAbility::Create, 'orders') ? 'orders' : null);
    }

    public function __invoke(Request $request): JsonResponse
    {
        if ($request->isMethod('POST')) {
            $token = new CsrfToken('beacon.relationship.orders', $request->request->getString('_token'));
            if (!$this->access->can(RecordAbility::Create, 'orders') || !$this->csrf->isTokenValid($token)) {
                throw new AccessDeniedHttpException();
            }
            $label = trim($request->request->getString('label'));
            if ('' === $label || mb_strlen($label) > 100) {
                throw new BadRequestHttpException();
            }
            new Catalog($this->db, 'orders')->save(null, ['name' => $label, 'detail' => 'Processing']);

            return new JsonResponse(['options' => [['id' => $this->db->lastInsertId(), 'label' => $label]], 'more' => false]);
        }
        $page = max(1, min(10000, $request->query->getInt('page', 1)));

        return new JsonResponse($this->orders->page($request->query->getString('q'), $page));
    }
}
