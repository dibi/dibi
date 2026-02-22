<?php declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


final readonly class Product
{
	public int $id;


	public function __construct(array $row)
	{
		$this->id = $row['id'];
	}
}


class ProductConnection extends Dibi\Connection
{
	public function createResultSet(Dibi\Drivers\Result $resultDriver): Dibi\Result
	{
		return parent::createResultSet($resultDriver)->setRowClass(Product::class);
	}
}


$config = ['driver' => 'sqlite', 'database' => ':memory:'];


test('row class need not be a descendant of Row', function () use ($config) {
	$conn = new Dibi\Connection($config);
	$fluent = $conn->select('1 AS id')->setupResult('setRowClass', Product::class);
	Assert::type(Product::class, $fluent->fetch());
	Assert::type(Product::class, $fluent->fetchAll()[0]);

	$source = $conn->dataSource('SELECT 1 AS id');
	$source->getResult()->setRowClass(Product::class);
	Assert::type(Product::class, $source->fetch());

	Assert::type(Product::class, (new ProductConnection($config))->fetch('SELECT 1 AS id'));
});


test('row may be an array', function () use ($config) {
	$conn = new Dibi\Connection($config);
	Assert::same(['id' => 1], $conn->select('1 AS id')->setupResult('setRowClass', null)->fetch());

	$source = $conn->dataSource('SELECT 1 AS id');
	$source->getResult()->setRowClass(null);
	Assert::same(['id' => 1], $source->fetch());
});
