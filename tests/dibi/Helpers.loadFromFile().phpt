<?php declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection(['driver' => 'sqlite', 'database' => ':memory:']);
$conn->nativeQuery('CREATE TABLE t (id INTEGER, txt TEXT)');

function load(string $sql): int
{
	return $GLOBALS['conn']->loadFile(Tester\FileMock::create(str_replace("\r\n", "\n", $sql)));
}


test('DELIMITER inside a string is a text', function () use ($conn) {
	Assert::same(2, load(<<<'XX'
		INSERT INTO t VALUES (1, 'nice
		DELIMITER foo');
		INSERT INTO t VALUES (2, '); DELETE FROM t; --foo');
		XX));
	Assert::same([1 => "nice\nDELIMITER foo", 2 => '); DELETE FROM t; --foo'], $conn->fetchPairs('SELECT id, txt FROM t'));
});


test('DELIMITER between statements changes the delimiter', function () use ($conn) {
	$conn->nativeQuery('DELETE FROM t');
	Assert::same(4, load(<<<'XX'
		INSERT INTO t VALUES (1, 'a');
		-- it's a comment
		/* another
		   'one */

		DELIMITER $$
		CREATE TRIGGER tr AFTER INSERT ON t WHEN NEW.id = 2 BEGIN
			INSERT INTO t VALUES (3, 'c');
		END$$
		-- comment
		delimiter ;
		INSERT INTO t VALUES (2, 'b');
		INSERT INTO t VALUES (4, 'd');
		XX));
	Assert::same([1, 2, 3, 4], $conn->query('SELECT id FROM t ORDER BY id')->fetchPairs(null, 'id'));
});


test('large comment before DELIMITER', function () {
	foreach (['/*', '-- ', '*/', "\n", ' ', '/**/', "--\n", '#'] as $fragment) {
		$comment = '/* ' . str_replace('*/', '* /', str_repeat($fragment, 100_000)) . " */\n";
		Assert::same(1, load("{$comment}DELIMITER $$\nSELECT 1$$\n"));
	}
});
