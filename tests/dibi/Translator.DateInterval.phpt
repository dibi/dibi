<?php declare(strict_types=1);

/**
 * @dataProvider ../databases.ini
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$conn = new Dibi\Connection($config);
$translator = new Dibi\Translator($conn);

switch ($config['driver']) {
	case 'mysqli':
		Assert::same("'10:20:30.000000'", $translator->formatValue(new DateInterval('PT10H20M30S'), null));
		Assert::same("'-1:00:00.000000'", $translator->formatValue(DateInterval::createFromDateString('-1 hour'), null));
		Assert::same("'00:00:00.000005'", $translator->formatValue(DateInterval::createFromDateString('5 microseconds'), null));
		Assert::exception(
			fn() => $translator->formatValue(new DateInterval('P2Y4DT6H8M'), null),
			Dibi\NotSupportedException::class,
			'Only time interval is supported.',
		);
		break;

	default:
		Assert::exception(
			fn() => $translator->formatValue(new DateInterval('PT10H20M30S'), null),
			Dibi\Exception::class,
		);
}
