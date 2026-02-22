<?php declare(strict_types=1);

use Dibi\Event;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


class LogDriver extends Dibi\Drivers\Dummy\Connection
{
	public array $log = [];
	public ?Throwable $savepointError = null;
	public ?Throwable $finishError = null;


	public function begin(?string $savepoint = null): void
	{
		$this->log[] = "begin $savepoint";
		$savepoint && $this->savepointError && throw $this->savepointError;
	}


	public function commit(?string $savepoint = null): void
	{
		$this->log[] = "commit $savepoint";
		$savepoint && $this->finishError && throw $this->finishError;
	}


	public function rollback(?string $savepoint = null): void
	{
		$this->log[] = "rollback $savepoint";
		$savepoint && $this->finishError && throw $this->finishError;
	}
}


test('every level has its own savepoint', function () {
	$conn = new Dibi\Connection(['driver' => $driver = new LogDriver]);
	$conn->transaction(function () use ($conn) {
		$conn->transaction(fn() => $conn->transaction(fn() => null));
		$conn->transaction(fn() => null);
	});
	Assert::same([
		'begin ', 'begin dibi_2', 'begin dibi_3', 'commit dibi_3', 'commit dibi_2', 'begin dibi_2', 'commit dibi_2', 'commit ',
	], $driver->log);
});


test('listeners are notified about savepoints', function () {
	$conn = new Dibi\Connection(['driver' => new LogDriver]);
	$events = [];
	$conn->onEvent[] = function (Event $event) use (&$events) {
		$events[] = [$event->type, $event->sql];
	};
	$conn->transaction(fn() => $conn->transaction(fn() => null));
	Assert::same([[Event::BEGIN, ''], [Event::BEGIN, 'dibi_2'], [Event::COMMIT, 'dibi_2'], [Event::COMMIT, '']], $events);
});


test('driver without savepoints makes the callback a part of the outer transaction', function () {
	$conn = new Dibi\Connection(['driver' => $driver = new LogDriver]);
	$driver->savepointError = new Dibi\NotSupportedException;
	$conn->transaction(function () use ($conn) {
		$conn->transaction(fn() => null);
		Assert::exception(fn() => $conn->transaction(fn() => throw new Exception('failed')), Exception::class, 'failed');
	});
	Assert::same(['begin ', 'begin dibi_2', 'begin dibi_2', 'commit '], $driver->log);
});


test('original exception is thrown when the savepoint is gone', function () {
	$conn = new Dibi\Connection(['driver' => $driver = new LogDriver]);
	$driver->finishError = new Dibi\DriverException('SAVEPOINT dibi_2 does not exist', 1305);
	Assert::exception(
		fn() => $conn->transaction(fn() => $conn->transaction(fn() => throw new Exception('deadlock'))),
		Exception::class,
		'deadlock',
	);
	Assert::same(['begin ', 'begin dibi_2', 'rollback dibi_2', 'rollback '], $driver->log);
});


test('savepoint dropped by an implicit commit is not an error', function () {
	$conn = new Dibi\Connection(['driver' => $driver = new LogDriver]);
	$driver->finishError = new Dibi\DriverException('SAVEPOINT dibi_2 does not exist', 1305);
	Assert::same('ok', $conn->transaction(fn() => $conn->transaction(fn() => 'ok')));

	$driver->finishError = new Dibi\DriverException('current transaction is aborted');
	Assert::exception(
		fn() => $conn->transaction(fn() => $conn->transaction(fn() => 'ok')),
		Dibi\DriverException::class,
		'current transaction is aborted',
	);
});
