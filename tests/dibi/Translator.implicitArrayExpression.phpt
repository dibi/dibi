<?php declare(strict_types=1);

/**
 * @dataProvider ../databases.ini
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$conn = new Dibi\Connection($config);


// an array as a value without a modifier is a translate error, nothing is sent to the database
$e = Assert::exception(
	fn() => $conn->translate('UPDATE [t] SET', ['a' => ['NOW()']]),
	Dibi\Exception::class,
	'SQL translate error: Use Dibi\Expression instead of array',
);
Assert::same(reformat('UPDATE [t] SET [a]=**Use Dibi\Expression instead of array**'), $e->getSql());

Assert::exception(
	fn() => $conn->translate('INSERT INTO [t]', ['a' => ['NOW()']]),
	Dibi\Exception::class,
	'SQL translate error: Use Dibi\Expression instead of array',
);

Assert::exception(
	fn() => $conn->translate('INSERT INTO [t] %m', ['a' => [['NOW()']]]),
	Dibi\Exception::class,
	'SQL translate error: Use Dibi\Expression instead of array',
);

Assert::exception(
	fn() => $conn->translate('SELECT * FROM [t] ORDER BY %by', ['a' => ['RAND()']]),
	Dibi\Exception::class,
	'SQL translate error: Use Dibi\Expression instead of array',
);


// explicit forms stay allowed
Assert::same(
	reformat('UPDATE [t] SET [a]=NOW()'),
	$conn->translate('UPDATE [t] SET', ['a' => new Dibi\Expression('NOW()')]),
);

Assert::same(
	reformat('UPDATE [t] SET [a]=NOW()'),
	$conn->translate('UPDATE [t] SET', ['a%ex' => ['NOW()']]),
);
