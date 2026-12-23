<?php

/**
 * @dataProvider ../databases.ini
 */

declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$conn = new Dibi\Connection($config);
$attack = '1=0) OR (1=1';


test('associative array in a list of conditions is a set of conditions', function () use ($conn, $attack) {
	Assert::same(
		reformat([
			'sqlsrv' => "SELECT * FROM [t] WHERE (([name] = N'1=0) OR (1=1') AND ([id] = 1)) AND (x > 2)",
			"SELECT * FROM [t] WHERE (([name] = '1=0) OR (1=1') AND ([id] = 1)) AND (x > 2)",
		]),
		$conn->translate('SELECT * FROM [t] WHERE %and', [['name' => $attack, 'id' => 1], ['x > %i', 2]])
	);

	Assert::same(
		reformat([
			'sqlsrv' => "SELECT * FROM [t] WHERE (([name] = N'1=0) OR (1=1'))",
			"SELECT * FROM [t] WHERE (([name] = '1=0) OR (1=1'))",
		]),
		(string) $conn->select('*')->from('t')->where([['name' => $attack]])
	);

	Assert::match(
		reformat([
			'sqlsrv' => "%A%WHERE (([name] = N'1=0) OR (1=1'))%A%",
			"%A%WHERE (([name] = '1=0) OR (1=1'))%A%",
		]),
		(string) $conn->dataSource('SELECT * FROM [t]')->where(['name' => $attack])
	);
});


test('object in %ex is not tokenized again', function () use ($conn) {
	$subquery = $conn->select('id')->from('t')->where('name = %s', "x' OR 1=1) #'");
	Assert::same(
		(string) $conn->select('*')->from('t')->where('id IN ?', $subquery),
		(string) $conn->select('*')->from('t')->where('id IN %ex', $subquery)
	);

	Assert::same(
		reformat('SELECT * FROM [t] WHERE [id] > 1 ORDER BY id'),
		$conn->translate('SELECT * FROM [t] WHERE %ex', new Dibi\Expression('[id] > ?', 1), 'ORDER BY id')
	);

	Assert::same(
		reformat('SELECT * FROM [t] WHERE  [id] > 1 ORDER BY id'),
		$conn->translate('SELECT * FROM [t] WHERE %ex', new ArrayIterator(['[id] > ?', 1]), 'ORDER BY id')
	);
});


test('associative array is not an expression', function () use ($conn, $attack) {
	foreach ([
		['SELECT * FROM [t] WHERE %ex', ['name' => $attack]],
		['SELECT * FROM [t] WHERE %sql', ['name' => $attack]],
		['SELECT * FROM [t] WHERE %and', ['id%ex' => ['name' => $attack]]],
		['SELECT * FROM [t] WHERE %and', [new ArrayIterator(['name' => $attack])]],
	] as $args) {
		Assert::exception(function () use ($conn, $args) {
			$conn->translate(...$args);
		}, Dibi\Exception::class, 'SQL translate error: Associative array is not an expression');
	}
});
