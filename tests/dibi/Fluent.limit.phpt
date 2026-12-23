<?php

declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection($config);

// limit & offset accept only a number in UPDATE, DELETE, INSERT ... SELECT and WITH
foreach ([
	function () use ($conn) { return $conn->update('t', ['a' => 1]); },
	function () use ($conn) { return $conn->delete('t'); },
	function () use ($conn) { return $conn->command()->insert()->into('t')->select('*')->from('u'); },
	function () use ($conn) { return $conn->command()->with('x AS (SELECT 1)')->select('*')->from('x'); },
] as $create) {
	foreach (['limit', 'offset'] as $method) {
		foreach (['1; DROP TABLE t', 'x', ''] as $value) {
			Assert::exception(function () use ($create, $method, $value) {
				$create()->$method($value)->toDataSource();
			}, Dibi\Exception::class, "Expected number, '%a?%' given.");
		}
	}
}

Assert::same(
	reformat('UPDATE [t] SET [a]=1 LIMIT 10'),
	(string) $conn->update('t', ['a' => 1])->limit('10')
);

Assert::same(
	reformat('WITH x AS (SELECT 1) SELECT * FROM [x] LIMIT 10 OFFSET 5'),
	(string) $conn->command()->with('x AS (SELECT 1)')->select('*')->from('x')->limit(10)->offset(5)
);
