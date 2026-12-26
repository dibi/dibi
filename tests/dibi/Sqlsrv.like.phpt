<?php declare(strict_types=1);

/**
 * @dataProvider? ../databases.ini sqlsrv
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection($config);

// wildcards in the value are not special and characters outside the code page are kept
foreach (['a%b', 'a_b', 'a[b', "a'b", 'žluťoučký', '日本'] as $value) {
	Assert::same(1, $conn->fetchSingle('SELECT CASE WHEN ? LIKE %~like~ THEN 1 ELSE 0 END', "-$value-", $value));
	Assert::same(0, $conn->fetchSingle('SELECT CASE WHEN ? LIKE %~like~ THEN 1 ELSE 0 END', '-axb-', $value));
}
