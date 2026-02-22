<?php declare(strict_types=1);

/**
 * This file is part of the Dibi, smart database abstraction layer (https://dibi.deegee.dev)
 * Copyright (c) 2005 David Grudl (https://davidgrudl.com)
 */

namespace Dibi\Drivers\PDO;

use Dibi;
use Dibi\{Drivers, Helpers};
use PDO;
use function in_array;


/**
 * The driver for PDO result set.
 */
class Result implements Drivers\Result
{
	public function __construct(
		private \PDOStatement $resultSet,
		private readonly string $driverName,
	) {
	}


	/**
	 * Returns the number of rows in a result set.
	 */
	public function getRowCount(): int
	{
		return $this->resultSet->rowCount();
	}


	/**
	 * Fetches the row at current position and moves the internal cursor to the next position.
	 * @param  bool  $assoc  true for associative array, false for numeric
	 */
	public function fetch(bool $assoc): ?array
	{
		try {
			$row = $this->resultSet->fetch($assoc ? PDO::FETCH_ASSOC : PDO::FETCH_NUM);
		} catch (\PDOException $e) {
			if (!$e->errorInfo) { // error of PDO itself, not of the database
				throw new Dibi\DriverException($e->getMessage());
			}

			$row = false;
		}

		if ($row === false) {
			[$sqlState, $code, $message] = $this->resultSet->errorInfo();
			if (!in_array(substr((string) $sqlState, 0, 2), ['', '00', '01', '02'], true)) { // success, warning, no data
				throw new Dibi\DriverException("SQLSTATE[$sqlState]: $message", $code ?? 0);
			}
		}

		return Helpers::false2Null($row);
	}


	/**
	 * Moves cursor position without fetching row.
	 */
	public function seek(int $row): bool
	{
		throw new Dibi\NotSupportedException('Cannot seek an unbuffered result set.');
	}


	/**
	 * Frees the resources allocated for this result set.
	 */
	public function free(): void
	{
		unset($this->resultSet);
	}


	/**
	 * Returns metadata for all columns in a result set.
	 * @throws Dibi\Exception
	 */
	public function getResultColumns(): array
	{
		$count = $this->resultSet->columnCount();
		$columns = [];
		for ($i = 0; $i < $count; $i++) {
			try {
				$row = @$this->resultSet->getColumnMeta($i); // @ is escalated to exception
			} catch (\PDOException) {
				$row = false;
			}

			if ($row === false) {
				throw new Dibi\NotSupportedException('Driver does not support meta data.');
			}

			$row += [
				'table' => null,
				'native_type' => 'VAR_STRING',
			];

			$columns[] = [
				'name' => $row['name'],
				'table' => $row['table'],
				'nativetype' => $row['native_type'],
				'type' => $row['native_type'] === 'TIME' && $this->driverName === 'mysql' ? Dibi\Type::TimeInterval : null,
				'fullname' => $row['table'] ? $row['table'] . '.' . $row['name'] : $row['name'],
				'vendor' => $row,
			];
		}

		return $columns;
	}


	/**
	 * Returns the result set resource.
	 */
	public function getResultResource(): ?\PDOStatement
	{
		return $this->resultSet ?? null;
	}


	/**
	 * Decodes data from result set.
	 */
	public function unescapeBinary(string $value): string
	{
		return $value;
	}
}
