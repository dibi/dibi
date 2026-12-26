<?php declare(strict_types=1);

/**
 * @dataProvider ../databases.ini
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection($config);
$conn->loadFile(__DIR__ . "/data/$config[system].sql");

$queries = [];
$conn->onEvent[] = function (Dibi\Event $event) use (&$queries): void {
	$queries[] = $event->sql;
};


test('Fluent is a subquery and is not executed', function () use ($conn, &$queries) {
	$fluent = $conn->select('customer_id')->from('orders')->where('amount > %i', 5);
	foreach ([
		['WHERE [customer_id] IN', $fluent],
		['WHERE [customer_id] IN ?', $fluent],
		['WHERE [customer_id] IN %in', $fluent],
		['WHERE [customer_id] IN %ex', $fluent],
		['WHERE [customer_id] IN %SQL', $fluent],
		['WHERE [customer_id] IN', new Dibi\Expression('?', $fluent)],
	] as $args) {
		Assert::same(
			reformat('WHERE [customer_id] IN (SELECT [customer_id] FROM [orders] WHERE amount > 5)'),
			$conn->translate(...$args),
		);
	}

	Assert::same(
		reformat('WHERE ([customer_id] IN (SELECT [customer_id] FROM [orders] WHERE amount > 5))'),
		$conn->translate('WHERE %and', ['customer_id%in' => $fluent]),
	);
	Assert::same(
		reformat('SELECT * FROM [customers] WHERE customer_id IN (SELECT [customer_id] FROM [orders] WHERE amount > 5)'),
		(string) $conn->select('*')->from('customers')->where('customer_id IN %in', $fluent),
	);
	Assert::same(
		reformat('UPDATE [customers] SET [customer_id]=(SELECT [customer_id] FROM [orders] WHERE amount > 5)'),
		$conn->translate('UPDATE [customers] SET', ['customer_id' => $fluent]),
	);
	Assert::same([], $queries);
});


test('DataSource is a subquery and is not executed', function () use ($conn, &$queries) {
	$source = $conn->dataSource('orders')->select('customer_id');
	Assert::match(
		reformat('WHERE [customer_id] IN (%A?%SELECT [customer_id]%A?%FROM [orders]%A?%)'),
		$conn->translate('WHERE [customer_id] IN', $source),
	);
	Assert::match(
		reformat('SELECT * FROM (%A?%SELECT [customer_id]%A?%FROM [orders]%A?%)'),
		(string) $conn->select('*')->from($source),
	);
	Assert::same([], $queries);
});


test('result of the query is right', function () use ($conn) {
	$expected = $conn->query('SELECT [name] FROM [customers] WHERE [customer_id] IN (SELECT [customer_id] FROM [orders]) ORDER BY [name]')
		->fetchAll();
	Assert::count(3, $expected);

	foreach ([$conn->select('customer_id')->from('orders'), $conn->dataSource('orders')->select('customer_id')] as $subquery) {
		Assert::equal(
			$expected,
			$conn->query('SELECT [name] FROM [customers] WHERE [customer_id] IN', $subquery, 'ORDER BY [name]')->fetchAll(),
		);
	}
});


test('Result is still expanded to its rows', function () use ($conn) {
	Assert::match(
		'WHERE x IN (%a%)',
		$conn->translate('WHERE x IN %in', $conn->query('SELECT [customer_id] FROM [orders]')),
	);
});
