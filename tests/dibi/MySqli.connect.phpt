<?php declare(strict_types=1);

/**
 * @dataProvider? ../databases.ini mysql
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


if ($config['driver'] !== 'mysqli') {
	Tester\Environment::skip('The options belong to the driver mysqli.');
}

$conn = new Dibi\Connection(['sqlmode' => 'ANSI_QUOTES,NO_ZERO_DATE', 'timezone' => '+05:00'] + $config);
Assert::same('ANSI_QUOTES,NO_ZERO_DATE', $conn->fetchSingle('SELECT @@sql_mode'));
Assert::same('+05:00', $conn->fetchSingle('SELECT @@time_zone'));

// the option is a value, not SQL
Assert::exception(
	fn() => new Dibi\Connection(['sqlmode' => "ANSI_QUOTES', time_zone='+05:00"] + $config),
	Dibi\DriverException::class,
	"Variable 'sql_mode' can't be set to the value of%a%",
);

Assert::exception(
	fn() => new Dibi\Connection(['timezone' => "+05:00', sql_mode='ANSI_QUOTES"] + $config),
	Dibi\DriverException::class,
	'Unknown or incorrect time zone:%a%',
);
