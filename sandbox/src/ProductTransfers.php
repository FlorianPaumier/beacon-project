<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\CsvExport;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\CsvImport;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\ExportSelection;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\ImportPolicy;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\Transfers;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

final readonly class ProductTransfers
{
    public function __construct(private \PDO $db, private Security $security, private Authorizer $access, private CsrfTokenManagerInterface $csrf, private Dashboard $dashboard, private Environment $twig, private TranslatorInterface $translator)
    {
    }

    public function __invoke(Request $request, ?string $exportId = null): Response
    {
        $form = $request->request;
        if (!$this->security->isGranted('ROLE_ADMIN') || ($request->isMethod('POST') && !$this->csrf->isTokenValid(new CsrfToken('products.transfer', $form->getString('_token'))))) {
            throw new AccessDeniedHttpException();
        }
        $runs = new Transfers($this->db, $this->access, fn () => $this->security->getUser()?->getUserIdentifier() ?? '');
        if (null !== $exportId) {
            try {
                $run = $runs->status($exportId);
            } catch (\DomainException) {
                throw new AccessDeniedHttpException();
            }
            if ('products' !== $run['scope'] || 'export' !== $run['kind'] || 'complete' !== $run['status']) {
                throw new AccessDeniedHttpException();
            }
            $expires = $this->db->prepare('SELECT expires FROM beacon_expiry WHERE run=?');
            $expires->execute([$exportId]);
            $available = (int) $expires->fetchColumn() > time();

            return new Response($this->twig->render('export.html.twig', compact('exportId', 'available')), headers: ['Cache-Control' => 'private, no-store']);
        }
        $catalog = new Catalog($this->db, 'products');
        $csv = $form->getString('csv', "Product,Code\nNotebook,NB01");
        $action = $request->isMethod('POST') ? $form->getString('action') : '';
        $errors = $preview = $mapping = $headers = $skipped = [];
        $retry = $request->isMethod('POST') ? $form->getString('retry') : $request->query->getString('retry');
        $failed = [];
        if ('' !== $retry) {
            try {
                $run = $runs->status($retry);
                if ('products' !== $run['scope'] || 'import' !== $run['kind']) {
                    throw new AccessDeniedHttpException();
                }
                $failed = $runs->errors($retry);
            } catch (\DomainException) {
                throw new AccessDeniedHttpException();
            }
            if (!$failed) {
                $retry = '';
                $errors = ['No failed rows remain.'];
                $action = '';
            } elseif (!$request->isMethod('POST')) {
                $csv = '';
                $errors = $failed;
            }
        }
        $duplicates = $form->getString('duplicates', 'reject');
        $search = trim($form->getString('search'));
        $exporting = in_array($action, ['export', 'selected'], true);
        $columns = ($exporting || 'choose' === $action) ? $form->all('columns') : ['name', 'detail'];
        $choices = null;
        try {
            if ($request->query->has('download')) {
                $download = $request->query->getString('download');
                if ('products' !== $runs->status($download)['scope']) {
                    throw new AccessDeniedHttpException();
                }
                return new Response($runs->download($download), headers: ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="products.csv"', 'Cache-Control' => 'private, no-store']);
            }
            $query = new TableQuery(1, 100, ['name'], '' === $search ? [] : [$search], [], null, false);
            if (in_array($action, ['choose', 'selected'], true)) {
                $choices = $catalog->fetch($query);
            }
            if ($exporting) {
                $keys = null;
                if (null !== $choices) {
                    $keys = $form->all('keys');
                    if (!$keys || array_filter($keys, static fn ($key) => !is_string($key) || !isset($choices->rows[$key]))) {
                        throw new \InvalidArgumentException('Choose at least one product from the current results.');
                    }
                }
                if (array_filter($columns, static fn ($column) => !is_string($column)) || count(array_unique($columns)) !== count($columns)) {
                    throw new \InvalidArgumentException('Invalid export selection.');
                }
                $selection = new ExportSelection(['name', 'detail'], $columns, $query, $keys);
                $id = $runs->start('products', RecordAbility::Export);
                $runs->export($id, fn () => $catalog, $selection, new CsvExport(), fn ($event) => $this->dashboard->inbox()->send('product-export-'.$event, $this->translator->trans('Product export ready')));
            }
            if ('' === $retry || $request->isMethod('POST')) {
                $file = new CsvImport($csv);
                $headers = $file->headers;
            }
            if (in_array($action, ['preview', 'import'], true)) {
                foreach ($headers as $i => $header) {
                    $field = $form->all('mapping')[$i] ?? '';
                    if (!is_string($field)) {
                        throw new \InvalidArgumentException('Unknown, duplicate or unauthorized mapping.');
                    }
                    if ('' !== $field) {
                        $mapping[$header] = $field;
                    }
                }
                $seen = [];
                $policy = new ImportPolicy(['name', 'detail'], static function (array $row) {
                    if ('' === trim($row['name'] ?? '') || strlen($row['name']) > 100) {
                        throw new \InvalidArgumentException('Provide a product name up to 100 bytes.');
                    }
                }, function (array $row) use (&$seen) {
                    $query = $this->db->prepare("SELECT 1 FROM records WHERE kind='products' AND name=?");
                    $query->execute([$row['name']]);

                    if (!$query->fetchColumn()) {
                        return false;
                    }
                    $seen[$row['name']] = true;

                    return true;
                }, fn ($row) => $catalog->save(null, $row));
                $preview = $file->map($mapping, $policy->fields);
                $errors = $policy->preview($file, $mapping, $duplicates);
                if ($failed) {
                    if (array_diff_key($failed, $preview)) {
                        throw new \InvalidArgumentException('Include all failed rows in their original positions.');
                    }
                    $preview = array_intersect_key($preview, $failed);
                    $errors = array_intersect_key($errors, $failed);
                }
                if ('preview' === $action) {
                    foreach ($preview as $position => $row) {
                        if (isset($errors[$position])) {
                            continue;
                        }
                        $name = $row['name'];
                        if (isset($seen[$name])) {
                            if ('skip' === $duplicates) {
                                $skipped[$position] = true;
                            } else {
                                $errors[$position] = 'Duplicate product name in this file.';
                            }
                        }
                        $seen[$name] = true;
                    }
                    ksort($errors);
                }
                if ('import' === $action) {
                    $id = '' === $retry ? $runs->start('products', RecordAbility::Import) : $retry;
                    $policy->execute($runs, $id, $file, $mapping, $duplicates, '' !== $retry);
                    $errors = $runs->errors($id);
                    $preview = array_intersect_key($preview, $errors);
                    $retry = $errors ? $id : '';
                }
            }
        } catch (\LogicException $error) {
            $preview = [];
            $errors = [$error->getMessage()];
        }
        $imports = $runs->history('products', RecordAbility::Import);
        $exports = $runs->history('products', RecordAbility::Export);

        return new Response($this->twig->render('transfers.html.twig', compact('csv', 'headers', 'mapping', 'duplicates', 'errors', 'preview', 'skipped', 'retry', 'imports', 'exports', 'choices', 'search', 'columns', 'exporting')));
    }
}
