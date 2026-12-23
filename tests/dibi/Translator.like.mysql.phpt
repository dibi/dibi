<?php

/**
 * @dataProvider? ../databases.ini mysql
 */

declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


test('value stays in the string and wildcards are escaped in every SQL mode', function () use ($config) {
	foreach (['', 'NO_BACKSLASH_ESCAPES'] as $mode) {
		$conn = new Dibi\Connection($config);
		$conn->query('SET sql_mode = %s', $mode);

		Assert::null($conn->fetchSingle('SELECT 1 FROM DUAL WHERE 0 AND ? LIKE %~like~', 'a', "' OR 1=1 -- "));
		foreach (['a%b', 'a_b', 'a\b', "a'b", 'a"b', "a\nb"] as $value) {
			Assert::truthy($conn->fetchSingle('SELECT ? LIKE %~like~', "-$value-", $value));
			Assert::falsey($conn->fetchSingle('SELECT ? LIKE %~like~', '-axb-', $value));
		}
	}
});


test('value stays in the string in a multibyte charset', function () use ($config) {
	$conn = new Dibi\Connection([
		'charset' => 'gbk',
		'dsn' => ($config['dsn'] ?? '') . ';charset=gbk',
	] + $config);

	Assert::null($conn->fetchSingle('SELECT 1 FROM DUAL WHERE 0 AND 1 LIKE %~like~', "\x95' OR 1=1 -- "));
});
