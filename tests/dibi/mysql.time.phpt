<?php declare(strict_types=1);

/**
 * @dataProvider? ../databases.ini mysql
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$conn = new Dibi\Connection($config);

$conn->query('DROP TABLE IF EXISTS timetest');
$conn->query('CREATE TABLE timetest (col TIME NOT NULL) ENGINE=InnoDB');
$conn->query('INSERT INTO timetest VALUES ("12:30:40")');
Assert::equal(new DateInterval('PT12H30M40S'), $conn->fetchSingle('SELECT * FROM timetest'));


test('fractional seconds', function () use ($conn) {
	$conn->query('DROP TABLE timetest');
	$conn->query('CREATE TABLE timetest (col TIME(6) NOT NULL) ENGINE=InnoDB');
	foreach (['10:20:30.500000', '-00:00:01.000009', '838:59:58.000249', '00:00:00.000000'] as $time) {
		$conn->query('DELETE FROM timetest');
		$conn->query('INSERT INTO timetest VALUES (%s)', $time);
		Assert::same($time, $conn->fetchSingle('SELECT col FROM timetest')->format('%r%H:%I:%S.%F'));
	}

	$conn->query('ALTER TABLE timetest MODIFY col TIME(1) NOT NULL');
	$conn->query('UPDATE timetest SET col = %s', '10:20:30.5');
	Assert::same(0.5, $conn->fetchSingle('SELECT col FROM timetest')->f);
});
