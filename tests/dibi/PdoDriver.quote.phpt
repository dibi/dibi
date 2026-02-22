<?php declare(strict_types=1);

use Dibi\Drivers\PDO\Connection;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


class MockPDO extends PDO
{
	public function quote(string $string, int $type = PDO::PARAM_STR): string|false
	{
		return $string === "\xFF" ? false : parent::quote($string, $type);
	}
}


$pdo = new MockPDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
$driver = new Connection(['resource' => $pdo]);

Assert::same("'a''b'", $driver->escapeText("a'b"));

foreach ([
	fn() => $driver->escapeText("\xFF"),
	fn() => $driver->escapeBinary("\xFF"),
	fn() => $driver->getReflector()->escapeLike("\xFF", 0),
] as $escape) {
	Assert::exception($escape, Dibi\DriverException::class, 'Value cannot be escaped%a%');
}
