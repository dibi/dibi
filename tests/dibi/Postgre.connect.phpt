<?php

/**
 * @dataProvider? ../databases.ini postgre
 */

declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


if ($config['driver'] !== 'postgre') {
	Tester\Environment::skip('The schema is an option of the native driver.');
}


test('schema is an identifier', function () use ($config) {
	$conn = new Dibi\Connection(['schema' => ['public', 'pg_catalog']] + $config);
	Assert::same('public, pg_catalog', $conn->fetchSingle('SHOW search_path'));

	$conn = new Dibi\Connection(['schema' => 'x"; SELECT 1; --'] + $config);
	Assert::same('"x""; SELECT 1; --"', $conn->fetchSingle('SHOW search_path'));
});
