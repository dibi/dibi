<?php declare(strict_types=1);

/**
 * @dataProvider ../databases.ini
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$conn = new Dibi\Connection($config);


// keys of a list are not used, so a modifier in a key is ignored and the value is escaped
Assert::same(
	reformat([
		'sqlsrv' => "SELECT * FROM [t] WHERE [id] IN (N'1) OR (1=1')",
		"SELECT * FROM [t] WHERE [id] IN ('1) OR (1=1')",
	]),
	$conn->translate('SELECT * FROM [t] WHERE [id] IN %in', ['x%sql' => '1) OR (1=1']),
);

Assert::same(
	reformat([
		'sqlsrv' => "SELECT * FROM [t] WHERE [id] IN (N'1) OR (1=1')",
		"SELECT * FROM [t] WHERE [id] IN ('1) OR (1=1')",
	]),
	$conn->translate('SELECT * FROM [t] WHERE [id] IN %l', ['x%sql' => '1) OR (1=1']),
);


// a subquery still works through Dibi\Expression
Assert::same(
	reformat('SELECT * FROM [t] WHERE [id] IN (1, (SELECT MAX([id]) FROM [u]))'),
	$conn->translate('SELECT * FROM [t] WHERE [id] IN %in', [1, new Dibi\Expression('(SELECT MAX([id]) FROM [u])')]),
);
