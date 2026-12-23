<?php declare(strict_types=1);

/**
 * @dataProvider? ../databases.ini sqlsrv
 */

use Dibi\Type;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$conn = new Dibi\Connection($config);

$result = $conn->query(<<<'XX'
	SELECT
		CAST(5 AS int) AS [int],
		CAST(1 AS bit) AS [bit],
		CAST(1.5 AS float) AS [float],
		CAST(-0.5 AS decimal(10, 2)) AS [decimal],
		CAST('a' AS nvarchar(10)) AS [nvarchar],
		CAST('2026-01-02 03:04:05' AS datetime2) AS [datetime],
		CAST('2026-01-02' AS date) AS [date],
		CAST(0x4142 AS varbinary(10)) AS [binary]
	XX);

Assert::same([
	'int' => Type::Integer,
	'bit' => Type::Bool,
	'float' => Type::Float,
	'decimal' => Type::Float,
	'nvarchar' => Type::Text,
	'datetime' => Type::DateTime,
	'date' => Type::Date,
	'binary' => Type::Binary,
], $result->getTypes());

Assert::same('int', $result->getColumns()[0]->getNativeType());

Assert::equal([
	'int' => 5,
	'bit' => true,
	'float' => 1.5,
	'decimal' => -0.5,
	'nvarchar' => 'a',
	'datetime' => new Dibi\DateTime('2026-01-02 03:04:05'),
	'date' => new Dibi\DateTime('2026-01-02'),
	'binary' => 'AB',
], $result->fetch()->toArray());
