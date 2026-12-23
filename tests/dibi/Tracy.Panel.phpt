<?php

declare(strict_types=1);

use Dibi\Bridges\Tracy\Panel;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$conn = new Dibi\Connection(['driver' => 'sqlite', 'database' => ':memory:']);
$value = '<img src=x onerror=alert(1)>';
$escaped = '&lt;img src=x onerror=alert(1)&gt;';


test('panel of an exception is HTML in CLI too', function () use ($conn, $value, $escaped) {
	$e = Assert::exception(function () use ($conn, $value) {
		$conn->query('INSERT INTO missing', ['txt' => $value]);
	}, Dibi\DriverException::class);
	$html = Panel::renderException($e)['panel'];
	Assert::contains($escaped, $html);
	Assert::notContains($value, $html);
});


test('bar panel is HTML in CLI too', function () use ($conn, $value, $escaped) {
	$panel = new Panel;
	$panel->register($conn);
	$conn->query('SELECT ? AS txt', $value);
	$html = $panel->getPanel();
	Assert::contains($escaped, $html);
	Assert::notContains($value, $html);
	Assert::contains('<table class="dump">', $html);
});
