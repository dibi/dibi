<?php declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
$driver = new Dibi\Drivers\PDO\Connection(['resource' => $pdo]);

Assert::same("X'0001ff'", $driver->escapeBinary("\x00\x01\xff"));
Assert::same("X''", $driver->escapeBinary(''));
