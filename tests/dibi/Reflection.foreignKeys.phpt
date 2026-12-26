<?php declare(strict_types=1);

/**
 * @dataProvider ../databases.ini !=odbc
 */

use Dibi\Reflection\{Column, ForeignKey};
use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$conn = new Dibi\Connection($config);
$conn->loadFile(__DIR__ . "/data/$config[system].sql");


function export(array $keys): array
{
	$getName = fn(Column $column): string => $column->getName();
	$res = array_map(fn(ForeignKey $key): array => [
		array_map($getName, $key->getLocalColumns()),
		$key->getForeignTable()->getName(),
		array_map($getName, $key->getForeignColumns()),
	], $keys);
	sort($res);
	return $res;
}


if ($config['system'] === 'sqlsrv') {
	Assert::exception(
		fn() => $conn->getDatabaseInfo()->getTable('orders')->getForeignKeys(),
		Dibi\NotImplementedException::class,
	);
	return;
}


test('foreign keys of a table', function () use ($conn, $config) {
	$table = $conn->getDatabaseInfo()->getTable('orders');
	Assert::same([
		[['customer_id'], 'customers', ['customer_id']],
		[['product_id'], 'products', ['product_id']],
	], export($table->getForeignKeys()));

	[$key] = $table->getForeignKeys();
	Assert::same('orders', $key->getLocalColumns()[0]->getTable()->getName());
	Assert::same($key->getForeignTable()->getName(), $key->getForeignColumns()[0]->getTable()->getName());
	if ($config['system'] === 'sqlite') {
		Assert::null($key->getName());
	} else {
		Assert::match('orders_%a%', $key->getName());
	}

	Assert::same([], $conn->getDatabaseInfo()->getTable('customers')->getForeignKeys());
});


test('key of more columns keeps their pairs', function () use ($conn, $config) {
	$engine = $config['system'] === 'mysql' ? 'ENGINE=InnoDB' : '';
	$conn->query('DROP TABLE IF EXISTS fk_child');
	$conn->query('DROP TABLE IF EXISTS [Fk_Parent]');
	$conn->query('CREATE TABLE [Fk_Parent] (a INT NOT NULL, b INT NOT NULL, c INT UNIQUE, PRIMARY KEY (b, a)) %SQL', $engine);
	$conn->query('CREATE TABLE fk_child (x INT, y INT, FOREIGN KEY (y, x) REFERENCES [Fk_Parent] (b, a)) %SQL', $engine);

	[[$local, $foreignTable, $foreign]] = export($conn->getDatabaseInfo()->getTable('fk_child')->getForeignKeys());
	Assert::same('Fk_Parent', $foreignTable);
	Assert::equal(['y' => 'b', 'x' => 'a'], array_combine($local, $foreign));

	if ($config['system'] === 'sqlite') { // columns of the primary key are used when they are omitted
		$conn->query('CREATE TABLE fk_implicit (x INT, y INT, FOREIGN KEY (y, x) REFERENCES [Fk_Parent])');
		Assert::same(
			[[['y', 'x'], 'Fk_Parent', ['b', 'a']]],
			export($conn->getDatabaseInfo()->getTable('fk_implicit')->getForeignKeys()),
		);
		$conn->query('DROP TABLE fk_implicit');
	}

	$conn->query('DROP TABLE fk_child');
	$conn->query('DROP TABLE [Fk_Parent]');
});
