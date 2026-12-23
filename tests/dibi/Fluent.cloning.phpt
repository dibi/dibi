<?php

declare(strict_types=1);

use Dibi\Fluent;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection($config);

$fluent = new Fluent($conn);
$fluent->select('*')->from('table')->where('x=1');
$dolly = clone $fluent;
$dolly->where('y=1');
$dolly->clause('FOO');

Assert::same(reformat('SELECT * FROM [table] WHERE x=1'), (string) $fluent);
Assert::same(reformat('SELECT * FROM [table] WHERE x=1 AND y=1 FOO'), (string) $dolly);


$fluent = new Fluent($conn);
$fluent->select('id')->from('table')->where('id = %i', 1);
$dolly = clone $fluent;
$dolly->where('cd = %i', 5);

Assert::same(reformat('SELECT [id] FROM [table] WHERE id = 1'), (string) $fluent);
Assert::same(reformat('SELECT [id] FROM [table] WHERE id = 1 AND cd = 5'), (string) $dolly);


// clone continues in the current clause
$fluent = $conn->delete('table')->where('id = %i', 1);
$dolly = clone $fluent;
$dolly->and('cd')->in([5]);

Assert::same(reformat('DELETE FROM [table] WHERE id = 1'), (string) $fluent);
Assert::same(reformat('DELETE FROM [table] WHERE id = 1 AND [cd] IN (5)'), (string) $dolly);


class MyFluent extends Fluent
{
	public function __clone()
	{
		parent::__clone();
	}
}

$dolly = clone (new MyFluent($conn))->select('*')->from('table');
Assert::same(reformat('SELECT * FROM [table] WHERE x=1'), (string) $dolly->where('x=1'));


$fluent = $conn->select('*')->from('table')->join('second');
$dolly = clone $fluent;
$dolly->on('x = y');
$fluent->as('s');

Assert::same(reformat('SELECT * FROM [table] JOIN [second] AS [s]'), (string) $fluent);
Assert::same(reformat('SELECT * FROM [table] JOIN [second] ON x = y'), (string) $dolly);


$fluent = new Fluent($conn);
$fluent->select('*')->from('table');
$dolly = clone $fluent;
$dolly->removeClause('select')->select('count(*)');

Assert::same(reformat('SELECT * FROM [table]'), (string) $fluent);
Assert::same(reformat('SELECT count(*) FROM [table]'), (string) $dolly);
