<?php

declare(strict_types=1);

use Dibi\Drivers;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


class MockOracleDriver extends Drivers\OracleDriver
{
	/** @var string */
	public $sql;


	public function __construct()
	{
	}


	public function query(string $sql): ?Dibi\ResultDriver
	{
		$this->sql = $sql;
		return new Drivers\NoDataResult(0);
	}
}


$driver = new MockOracleDriver;

foreach ([
	'items_seq' => 'items_seq',
	'HR.ITEMS$SEQ#1' => 'HR.ITEMS$SEQ#1',
	'"MySeq"' => '"MySeq"',
	'hr."My.Seq"' => 'hr."My.Seq"',
	'my seq' => '"my seq"',
	'(SELECT 1 FROM x) --' => '"(SELECT 1 FROM x) --"',
	'"a" , "b"' => '"""a"" , ""b"""',
	"a\n" => "\"a\n\"",
] as $sequence => $escaped) {
	$driver->getInsertId($sequence);
	Assert::same("SELECT $escaped.CURRVAL AS ID FROM DUAL", $driver->sql);
}
