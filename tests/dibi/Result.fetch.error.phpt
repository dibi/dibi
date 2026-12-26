<?php declare(strict_types=1);

/**
 * Test: error in the middle of reading rows is not the end of data.
 * @dataProvider ../databases.ini !=odbc
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$sql = match ($config['system']) { // the third row fails
	'sqlite' => 'SELECT 1 AS a UNION ALL SELECT 2 UNION ALL SELECT abs(-9223372036854775807 - 1)',
	'mysql' => '
		SELECT (SELECT 1 UNION ALL SELECT 2 FROM (SELECT 1) y WHERE t.n = 3) AS a
		FROM (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3) t',
	default => 'SELECT 1 / (3 - n) AS a FROM (VALUES (1), (2), (3)) t(n)',
};

$configs = [$config];
if ($config['system'] === 'mysql') {
	$configs[] = $config['driver'] === 'pdo'
		? ['options' => [(PHP_VERSION_ID < 80400 ? PDO::MYSQL_ATTR_USE_BUFFERED_QUERY : Pdo\Mysql::ATTR_USE_BUFFERED_QUERY) => false]] + $config
		: ['unbuffered' => true] + $config;
}

foreach ($configs as $config) {
	$conn = new Dibi\Connection($config);

	$rows = 0;
	$e = Assert::exception(function () use ($conn, $sql, &$rows) {
		foreach ($conn->nativeQuery($sql) as $row) {
			$rows++;
		}
	}, Dibi\DriverException::class, '~overflow|zero|more than 1 row~');
	Assert::notSame(0, $e->getCode());
	Assert::contains($rows, [0, 2]);

	$conn = new Dibi\Connection($config);
	Assert::exception(function () use ($conn, $sql) {
		$driver = $conn->nativeQuery($sql)->getResultDriver();
		while ($driver->fetch(assoc: false)) {
		}
	}, Dibi\DriverException::class);
}


// normal end of data, also after a warning
$conn = new Dibi\Connection(end($configs));
$sql = $config['system'] === 'mysql'
	? "SELECT 1 + 'abc' AS a"
	: 'SELECT SUM(n) AS a FROM (SELECT 1 AS n UNION ALL SELECT NULL) t';
Assert::count(1, $conn->nativeQuery($sql)->fetchAll());
Assert::same([], $conn->nativeQuery('SELECT 1 AS a WHERE 1 = 0')->fetchAll());
