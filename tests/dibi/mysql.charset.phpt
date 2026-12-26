<?php declare(strict_types=1);

/**
 * @dataProvider? ../databases.ini mysql
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


Assert::exception(
	fn() => new Dibi\Connection(isset($config['dsn'])
		? ['dsn' => $config['dsn'] . ';charset=gb18030'] + $config
		: ['charset' => 'gb18030'] + $config),
	Dibi\NotSupportedException::class,
	'Charset gb18030 is not supported.',
);
