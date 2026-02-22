<?php declare(strict_types=1);

use Dibi\Drivers\PDO\Connection;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


// database without an engine must not get unescaped identifiers
$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
$driver = new Connection(['resource' => $pdo]);
(new ReflectionProperty(Connection::class, 'driverName'))->setValue($driver, 'firebird');

Assert::exception(
	fn() => (new Dibi\Connection(['driver' => $driver]))->translate('%n', 'id, (SELECT "x")'),
	Dibi\NotSupportedException::class,
);
