<?php declare(strict_types=1);

/**
 * This file is part of the Dibi, smart database abstraction layer (https://dibi.deegee.dev)
 * Copyright (c) 2005 David Grudl (https://davidgrudl.com)
 */

namespace Dibi\Drivers\SQLite3;

use Dibi;
use Dibi\{Drivers, Helpers};
use function in_array;


/**
 * The driver for SQLite result set.
 */
class Result implements Drivers\Result
{
	public function __construct(
		private readonly \SQLite3Result $resultSet,
		private readonly \SQLite3 $connection,
	) {
	}


	/**
	 * Returns the number of rows in a result set.
	 * @throws Dibi\NotSupportedException
	 */
	public function getRowCount(): int
	{
		throw new Dibi\NotSupportedException('Row count is not available for unbuffered queries.');
	}


	/**
	 * Fetches the row at current position and moves the internal cursor to the next position.
	 * @param  bool  $assoc  true for associative array, false for numeric
	 */
	public function fetch(bool $assoc): ?array
	{
		$row = @$this->resultSet->fetchArray($assoc ? SQLITE3_ASSOC : SQLITE3_NUM); // @ is escalated to exception
		if (!$row && !in_array($code = $this->connection->lastErrorCode(), [0, 101], true)) { // SQLITE_OK, SQLITE_DONE
			throw new Dibi\DriverException($this->connection->lastErrorMsg(), $code);
		}

		return Helpers::false2Null($row);
	}


	/**
	 * Moves cursor position without fetching row.
	 * @throws Dibi\NotSupportedException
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
		$this->resultSet->finalize();
	}


	/**
	 * Returns metadata for all columns in a result set.
	 */
	public function getResultColumns(): array
	{
		$count = $this->resultSet->numColumns();
		$columns = [];
		$types = [
			SQLITE3_INTEGER => 'int',
			SQLITE3_FLOAT => 'float',
			SQLITE3_TEXT => 'text',
			SQLITE3_BLOB => 'blob',
			SQLITE3_NULL => 'null',
		];
		for ($i = 0; $i < $count; $i++) {
			$name = (string) $this->resultSet->columnName($i);
			$columns[] = [
				'name' => $name,
				'table' => null,
				'fullname' => $name,
				'nativetype' => $types[$this->resultSet->columnType($i)] ?? '',
			];
		}

		return $columns;
	}


	/**
	 * Returns the result set resource.
	 */
	public function getResultResource(): \SQLite3Result
	{
		return $this->resultSet;
	}


	/**
	 * Decodes data from result set.
	 */
	public function unescapeBinary(string $value): string
	{
		return $value;
	}
}
