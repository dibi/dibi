<?php declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


function buildPdoDriver(?int $errorMode)
{
	$pdo = new PDO('sqlite::memory:');
	if ($errorMode !== null) {
		$pdo->setAttribute(PDO::ATTR_ERRMODE, $errorMode);
	}

	new Dibi\Drivers\PDO\Connection(['resource' => $pdo]);
}


// PDO error mode: warning
Assert::exception(
	fn() => buildPdoDriver(PDO::ERRMODE_WARNING),
	Dibi\DriverException::class,
	'PDO connection in warning error mode is not supported.',
);


test(
	'PDO error mode: explicitly set silent',
	fn() => buildPdoDriver(PDO::ERRMODE_SILENT),
);


test(
	'PDO error mode: default, which is exception',
	fn() => buildPdoDriver(null),
);


test('PDO error mode: exception thrown while fetching is converted', function () {
	$conn = new Dibi\Connection(['driver' => 'pdo', 'resource' => new PDO('sqlite::memory:')]);
	$res = $conn->query('SELECT 1 UNION ALL SELECT abs(-9223372036854775807 - 1)');
	Assert::exception(
		fn() => $res->fetchAll(),
		Dibi\DriverException::class,
		'%a%integer overflow',
		1,
	);
});
