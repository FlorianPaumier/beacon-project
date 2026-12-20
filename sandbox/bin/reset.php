<?php

declare(strict_types=1);

use App\Fixtures;

require dirname(__DIR__).'/vendor/autoload.php';

$mode = $argv[1] ?? '--reset';
if ($argc > 2 || !in_array($mode, ['--reset', '--upgrade', '--add-stores'], true)) {
    fwrite(STDERR, "Usage: php bin/reset.php [--reset|--upgrade|--add-stores]\n");
    exit(2);
}

$dir = dirname(__DIR__).'/var';
if (!is_dir($dir)) {
    mkdir($dir);
}
$db = new PDO('sqlite:'.$dir.(getenv('APP_ENV') === 'test' ? '/test.sqlite' : '/dev.sqlite'));
$db->beginTransaction();
Fixtures::prepare($db, $mode);
$db->commit();

if ('test' === getenv('APP_ENV') && '--reset' === $mode) {
    $db->exec('DROP TABLE IF EXISTS beacon_accounts');
    App\TestAccounts::create($db)->register('admin', 'initial-password');
}
