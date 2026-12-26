<?php declare(strict_types=1);

/**
 * Test: errors are the same in silent and exception error mode of PDO.
 * @dataProvider ../databases.ini
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


if ($config['driver'] !== 'pdo') {
	Tester\Environment::skip('Only for PDO.');
}


function collectErrors(array $config, int $errorMode): array
{
	$pdo = new PDO(
		$config['dsn'],
		$config['username'] ?? $config['user'] ?? null,
		$config['password'] ?? null,
		[PDO::ATTR_ERRMODE => $errorMode],
	);
	$conn = new Dibi\Connection(['resource' => $pdo] + $config);
	$conn->loadFile(__DIR__ . "/data/$config[system].sql");

	$errors = [];
	foreach ([
		'syntax' => fn() => $conn->query('SELEC'),
		'unique' => fn() => $conn->query('INSERT INTO [products] ([product_id], [title]) VALUES (1, %s)', 'New'),
		'not null' => fn() => $conn->query('INSERT INTO [products] ([title]) VALUES (NULL)'),
		'commit' => fn() => $conn->commit(),
		'rollback' => fn() => $conn->rollback(),
		'sequence' => fn() => $conn->getInsertId('unknown'),
	] as $name => $operation) {
		$e = null;
		try {
			$operation();
		} catch (Throwable $e) {
		}

		$errors[$name] = $e ? [$e::class, $e->getCode(), $e->getMessage()] : null;
	}

	Assert::same($errorMode, $pdo->getAttribute(PDO::ATTR_ERRMODE));
	return $errors;
}


$errors = collectErrors($config, PDO::ERRMODE_SILENT);
Assert::same($errors, collectErrors($config, PDO::ERRMODE_EXCEPTION));

if ($config['system'] !== 'sqlsrv') {
	Assert::same(Dibi\UniqueConstraintViolationException::class, $errors['unique'][0]);
	Assert::same(Dibi\NotNullConstraintViolationException::class, $errors['not null'][0]);
}

Assert::same([Dibi\DriverException::class, 0, 'There is no active transaction'], $errors['commit']);
Assert::same([Dibi\DriverException::class, 0, 'There is no active transaction'], $errors['rollback']);
