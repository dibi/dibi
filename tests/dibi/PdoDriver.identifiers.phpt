<?php declare(strict_types=1);

use Dibi\Drivers\PDO\Connection;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


// database without its own rules in the driver
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
$driver = new Connection(['resource' => $pdo]);
(new ReflectionProperty(Connection::class, 'driverName'))->setValue($driver, 'firebird');

Assert::same('name', $driver->escapeIdentifier('name'));
Assert::same('RDB$NAME_1', $driver->escapeIdentifier('RDB$NAME_1'));
Assert::same('"two words"', $driver->escapeIdentifier('two words'));
Assert::same('"id, (SELECT ""x"")"', $driver->escapeIdentifier('id, (SELECT "x")'));
Assert::same("\"name\n\"", $driver->escapeIdentifier("name\n"));
Assert::same('""', $driver->escapeIdentifier(''));
