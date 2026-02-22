<?php declare(strict_types=1);

use Dibi\Drivers;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


class EmptyFirebirdResult extends Drivers\Ibase\Result
{
	public function __construct()
	{
	}


	public function fetch(bool $assoc): ?array
	{
		return null;
	}
}


class MockFirebirdDriver extends Drivers\Ibase\Connection
{
	public string $sql;


	public function __construct()
	{
	}


	public function query(string $sql): ?EmptyFirebirdResult
	{
		$this->sql = $sql;
		return new EmptyFirebirdResult;
	}
}


test('value of LIKE is a single string', function () {
	$engine = (new MockFirebirdDriver)->getReflector();
	Assert::same("'a''b' ESCAPE '\\'", $engine->escapeLike("a'b", 0));
	Assert::same("'%a' ESCAPE '\\'", $engine->escapeLike('a', 1));
	Assert::same("'a%' ESCAPE '\\'", $engine->escapeLike('a', 2));
	Assert::same("'%\\%\\_\\\\ OR 1=1%' ESCAPE '\\'", $engine->escapeLike('%_\ OR 1=1', 3));
});


test('limit & offset', function () {
	$engine = (new MockFirebirdDriver)->getReflector();
	foreach ([
		[10, null, 'SELECT FIRST 10 * FROM (SELECT 1)'],
		[0, null, 'SELECT FIRST 0 * FROM (SELECT 1)'],
		[null, 5, 'SELECT SKIP 5 * FROM (SELECT 1)'],
		[10, 5, 'SELECT FIRST 10 SKIP 5 * FROM (SELECT 1)'],
		[null, null, 'SELECT 1'],
		[null, 0, 'SELECT 1'],
	] as [$limit, $offset, $expected]) {
		$sql = 'SELECT 1';
		$engine->applyLimit($sql, $limit, $offset);
		Assert::same($expected, $sql);
	}

	foreach ([[-1, null], [null, -1]] as [$limit, $offset]) {
		Assert::exception(
			fn() => $engine->applyLimit($sql, $limit, $offset),
			Dibi\NotSupportedException::class,
			'Negative offset or limit.',
		);
	}
});


test('name of a table is escaped in the reflector', function () {
	$driver = new MockFirebirdDriver;
	$reflector = new Drivers\Engines\FirebirdEngine($driver);
	foreach (['getColumns', 'getIndexes', 'getForeignKeys', 'getIndices', 'getConstraints', 'getTriggersMeta', 'getTriggers'] as $method) {
		$reflector->$method("X' OR 'A'='A");
		Assert::contains("'X'' OR ''A''=''A'", $driver->sql);
	}
});
