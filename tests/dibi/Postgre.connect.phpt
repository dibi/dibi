<?php declare(strict_types=1);

/**
 * @dataProvider? ../databases.ini postgre
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


if ($config['driver'] !== 'postgre') {
	Tester\Environment::skip('The connection string is built only by the native driver.');
}

$connect = fn(array $change): Dibi\Connection => @new Dibi\Connection($change + $config); // @ the warning is converted to exception


test('value with a space is a single value', function () use ($connect) {
	$e = Assert::exception(
		fn() => $connect(['password' => 'wrong Zx9secret']),
		Dibi\DriverException::class,
	);
	Assert::notContains('Zx9secret', $e->getMessage());

	Assert::exception(
		fn() => $connect(['username' => 'postgres application_name=injected']),
		Dibi\DriverException::class,
		'%a%postgres application_name=injected%a%',
	);

	Assert::same('pg_catalog', $connect(['options' => '-c search_path=pg_catalog'])->fetchSingle('SHOW search_path'));
});


test('schema is an identifier', function () use ($connect) {
	Assert::same('public, pg_catalog', $connect(['schema' => ['public', 'pg_catalog']])->fetchSingle('SHOW search_path'));
	Assert::same('"x""; SELECT 1; --"', $connect(['schema' => 'x"; SELECT 1; --'])->fetchSingle('SHOW search_path'));
});


test('value escaped by the user is kept', function () use ($connect, $config) {
	foreach (["'-c search_path=pg_catalog'", '-c\ search_path=pg_catalog'] as $options) {
		Assert::same('pg_catalog', $connect(['options' => $options])->fetchSingle('SHOW search_path'));
	}

	Assert::same(1, $connect(['password' => "'$config[password]'"])->fetchSingle('SELECT 1'));
});
