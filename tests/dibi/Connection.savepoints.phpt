<?php

/**
 * @dataProvider ../databases.ini
 */

declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


if (!in_array($config['driver'], ['mysqli', 'postgre', 'sqlite'], true)) {
	Tester\Environment::skip('The driver does not support savepoints.');
}

$conn = new Dibi\Connection($config);
$conn->loadFile(__DIR__ . "/data/$config[system].sql");
$count = function () use ($conn): int {
	return (int) $conn->fetchSingle('SELECT COUNT(*) FROM [products]');
};

foreach (['simple', 'x; DROP TABLE [products]', 'a "b" `c` \'d\''] as $savepoint) {
	$conn->begin();
	$conn->query('INSERT INTO [products]', ['title' => 'one']);
	$conn->begin($savepoint);
	$conn->query('INSERT INTO [products]', ['title' => 'two']);
	Assert::same(5, $count());
	$conn->rollback($savepoint);
	Assert::same(4, $count());
	$conn->begin($savepoint);
	$conn->commit($savepoint);
	$conn->rollback();
	Assert::same(3, $count());
}
