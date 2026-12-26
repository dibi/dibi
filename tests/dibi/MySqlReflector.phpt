<?php declare(strict_types=1);

/**
 * @dataProvider? ../databases.ini mysql
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection($config);
$conn->loadFile(__DIR__ . "/data/$config[system].sql");
$conn->query('SET sql_mode = %s', 'ONLY_FULL_GROUP_BY');

$keys = $conn->getDriver()->getReflector()->getForeignKeys('orders');
usort($keys, fn(array $a, array $b): int => $a['name'] <=> $b['name']);

Assert::same([
	[
		'name' => 'orders_ibfk_3',
		'local' => ['customer_id'],
		'table' => 'customers',
		'foreign' => ['customer_id'],
		'onDelete' => 'NO ACTION',
		'onUpdate' => 'CASCADE',
	],
	[
		'name' => 'orders_ibfk_4',
		'local' => ['product_id'],
		'table' => 'products',
		'foreign' => ['product_id'],
		'onDelete' => 'NO ACTION',
		'onUpdate' => 'CASCADE',
	],
], $keys);
