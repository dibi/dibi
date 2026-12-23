<?php

declare(strict_types=1);

use Dibi\Drivers\PdoDriver;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


// database without its own rules in the driver
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
$driver = new PdoDriver(['resource' => $pdo]);
$property = new ReflectionProperty(PdoDriver::class, 'driverName');
$property->setAccessible(true);
$property->setValue($driver, 'firebird');

Assert::same('name', $driver->escapeIdentifier('name'));
Assert::same('RDB$NAME_1', $driver->escapeIdentifier('RDB$NAME_1'));
Assert::same('"two words"', $driver->escapeIdentifier('two words'));
Assert::same('"id, (SELECT ""x"")"', $driver->escapeIdentifier('id, (SELECT "x")'));
Assert::same("\"name\n\"", $driver->escapeIdentifier("name\n"));
Assert::same('""', $driver->escapeIdentifier(''));
