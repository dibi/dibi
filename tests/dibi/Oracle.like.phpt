<?php declare(strict_types=1);

use Dibi\Drivers;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$oracle = (new ReflectionClass(Drivers\OCI8\Connection::class))->newInstanceWithoutConstructor();

$pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
$pdoDriver = new Drivers\PDO\Connection(['resource' => $pdo]);
(new ReflectionProperty(Drivers\PDO\Connection::class, 'driverName'))->setValue($pdoDriver, 'oci');

foreach ([$oracle, $pdoDriver] as $driver) {
	Assert::same("'a''b' ESCAPE '\\'", $driver->escapeLike("a'b", 0));
	Assert::same("'%a' ESCAPE '\\'", $driver->escapeLike('a', 1));
	Assert::same("'a%' ESCAPE '\\'", $driver->escapeLike('a', 2));
	Assert::same("'%\\%\\_\\\\%' ESCAPE '\\'", $driver->escapeLike('%_\\', 3));
}
