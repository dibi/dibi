<?php declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


foreach ([['driver' => 'sqlite', 'database' => ':memory:'], ['driver' => 'pdo', 'dsn' => 'sqlite::memory:']] as $config) {
	$conn = new Dibi\Connection($config);
	$conn->nativeQuery('CREATE TABLE t (`a]b` INTEGER, `a b` INTEGER, `a[``b` INTEGER, a INTEGER)');
	$conn->query('INSERT INTO [t]', ['a]b' => 1, 'a b' => 2, 'a[`b' => 3, 'a' => 4]);

	foreach (['a]b' => 1, 'a b' => 2, 'a[`b' => 3, 'a' => 4] as $name => $value) {
		Assert::same($value, $conn->fetchSingle('SELECT %n FROM [t]', $name));
	}

	// unknown column is an error, not a text
	Assert::exception(
		fn() => $conn->query('SELECT %n FROM [t]', 'x]y'),
		Dibi\DriverException::class,
		'%a?%no such column: x]y%a?%',
	);
}
