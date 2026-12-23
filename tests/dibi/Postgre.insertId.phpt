<?php

/**
 * @dataProvider? ../databases.ini postgre
 */

declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection($config);
$conn->loadFile(__DIR__ . "/data/$config[system].sql");

$conn->query('INSERT INTO products', ['title' => 'Test']);
Assert::same(4, $conn->getInsertId('products_product_id_seq'));

// name of the sequence is not SQL
Assert::exception(function () use ($conn) {
	$conn->getInsertId("products_product_id_seq'); DROP TABLE orders; SELECT ('777");
}, Dibi\Exception::class);
Assert::truthy($conn->fetchSingle('SELECT COUNT(*) FROM orders'));
