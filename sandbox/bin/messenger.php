<?php

declare(strict_types=1);

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\CsvImport;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\ImportPolicy;
use Devgeek\BeaconAdmin\Transfer\Infrastructure\Transfers;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Middleware\SendMessageMiddleware;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Sender\SendersLocator;

require getcwd().'/vendor/autoload.php';

final readonly class ProcessTransfer
{
    public function __construct(public string $id)
    {
    }
}

$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE products (name TEXT)');
$access = new class implements Authorizer {
    public bool $enabled = true;

    public function can(Ability $ability, mixed $subject): bool
    {
        return $this->enabled && 'products' === $subject && in_array($ability, [RecordAbility::Import, RecordAbility::Export], true);
    }
};
$queue = new InMemoryTransport();
$container = new Container();
$container->set('transfers', $queue);
$sender = new MessageBus([new SendMessageMiddleware(new SendersLocator([ProcessTransfer::class => ['transfers']], $container))]);
// This isolated fixture has a single owner and one staged CSV. Real handlers
// restore the owner and input from trusted, private storage keyed by run ID.
$owner = static fn (): string => 'demo';
$producer = new Transfers($db, $access, $owner, static fn (string $id) => $sender->dispatch(new ProcessTransfer($id)));
$import = $producer->start('products', RecordAbility::Import);
$export = $producer->start('products', RecordAbility::Export);
if ('pending' !== $producer->status($import)['status'] || 'pending' !== $producer->status($export)['status']) {
    throw new RuntimeException('Producer ran work inline.');
}

$runs = new Transfers($db, $access, $owner);
$handler = static function (ProcessTransfer $message) use ($runs, $db): void {
    $run = $runs->status($message->id);
    if ('complete' === $run['status']) {
        return;
    }
    if ('products' !== $run['scope']) {
        throw new DomainException('Unknown scope.');
    }
    if ('import' === $run['kind']) {
        $policy = new ImportPolicy(['name'], static function (array $row): void {
            if ('' === trim($row['name'] ?? '')) {
                throw new InvalidArgumentException('A product name is required.');
            }
        }, static fn (): bool => false,
            static fn (array $row) => $db->prepare('INSERT INTO products VALUES (?)')->execute([$row['name']]));
        $policy->execute($runs, $message->id, new CsvImport("Name\nNotebook"), ['Name' => 'name']);

        return;
    }
    $runs->export($message->id, static fn () => new ArrayTableDataSource($db->query('SELECT name FROM products')->fetchAll(PDO::FETCH_ASSOC)));
};
$worker = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([ProcessTransfer::class => [$handler]]))]);
// Symfony 8 may return one envelope per poll. Symfony 7 can return the whole batch.
while ($batch = $queue->get()) {
    foreach ($batch as $envelope) {
        $delivery = $envelope->with(new ReceivedStamp('transfers'));
        $access->enabled = false;
        try {
            $worker->dispatch($delivery);
            throw new RuntimeException('Worker accepted revoked access.');
        } catch (Symfony\Component\Messenger\Exception\HandlerFailedException $failure) {
            if (!$failure->getPrevious() instanceof DomainException) {
                throw $failure;
            }
        }
        $access->enabled = true;
        $worker->dispatch($delivery);
        $worker->dispatch($delivery);
        $queue->ack($envelope);
    }
}
if ("{\"name\":\"Notebook\"}\n" !== $runs->download($export) || 1 !== $db->query('SELECT COUNT(*) FROM products')->fetchColumn()) {
    throw new RuntimeException('Queued transfer or redelivery failed.');
}
echo "Queued import, export, authorization and redelivery passed.\n";
