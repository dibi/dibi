<?php declare(strict_types=1);

/**
 * @dataProvider ../databases.ini
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection($config);
$conn->loadFile(__DIR__ . "/data/$config[system].sql");
$count = fn(): int => (int) $conn->fetchSingle('SELECT COUNT(*) FROM [products]');

if ($config['system'] === 'odbc') {
	foreach (['begin', 'commit', 'rollback'] as $method) {
		Assert::exception(fn() => $conn->$method('name'), Dibi\NotSupportedException::class);
	}
	exit;
}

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
	Assert::same(4, $count());
	$conn->rollback();
	Assert::same(3, $count());
}
