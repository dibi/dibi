<?php

declare(strict_types=1);

use Dibi\Drivers;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


class MockFirebirdDriver extends Drivers\FirebirdDriver
{
	/** @var string */
	public $sql;


	public function __construct()
	{
	}


	public function query(string $sql): ?Dibi\ResultDriver
	{
		$this->sql = $sql;
		return new Drivers\NoDataResult(0);
	}
}


test('value of LIKE is a single string', function () {
	$driver = new MockFirebirdDriver;
	Assert::same("'a''b' ESCAPE '\\'", $driver->escapeLike("a'b", 0));
	Assert::same("'%a' ESCAPE '\\'", $driver->escapeLike('a', 1));
	Assert::same("'a%' ESCAPE '\\'", $driver->escapeLike('a', 2));
	Assert::same("'%\\%\\_\\\\ OR 1=1%' ESCAPE '\\'", $driver->escapeLike('%_\ OR 1=1', 3));
});


test('name of a table is escaped in the reflector', function () {
	$driver = new MockFirebirdDriver;
	$reflector = new Drivers\FirebirdReflector($driver);
	foreach (['getColumns', 'getIndexes', 'getForeignKeys', 'getIndices', 'getConstraints', 'getTriggersMeta', 'getTriggers'] as $method) {
		$reflector->$method("X' OR 'A'='A");
		Assert::contains("'X'' OR ''A''=''A'", $driver->sql);
	}
});
