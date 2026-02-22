<?php declare(strict_types=1);

/**
 * This file is part of the Dibi, smart database abstraction layer (https://dibi.deegee.dev)
 * Copyright (c) 2005 David Grudl (https://davidgrudl.com)
 */

namespace Dibi;

use function func_get_args, is_array;


/**
 * Default implementation of IDataSource.
 */
class DataSource implements IDataSource
{
	private readonly string $sql;
	private ?Result $result = null;
	private ?int $count = null;
	private ?int $totalCount = null;

	/** @var array<?string>  column name => alias */
	private array $cols = [];

	/** @var array<string>  column name => direction */
	private array $sorting = [];

	/** @var list<array<mixed>> */
	private array $conds = [];
	private ?int $offset = null;
	private ?int $limit = null;


	/**
	 * @param  string  $sql  command or table or view name, as data source
	 */
	public function __construct(
		string $sql,
		private readonly Connection $connection,
	) {
		$this->sql = strpbrk($sql, " \t\r\n") === false
			? $connection->getDatabaseEngine()->escapeIdentifier($sql) // table name
			: '(' . $sql . ') t'; // SQL command
	}


	/**
	 * Selects columns to query.
	 * @param  string|array<?string>  $col  column name or array of column names
	 * @param  string  $as        column alias
	 */
	public function select(string|array $col, ?string $as = null): static
	{
		if (is_array($col)) {
			$this->cols = $col;
		} else {
			$this->cols[$col] = $as;
		}

		$this->result = null;
		return $this;
	}


	/**
	 * Adds conditions to query.
	 */
	public function where(mixed $cond): static
	{
		$this->conds[] = is_array($cond)
			? $cond // TODO: not consistent with select and orderBy
			: func_get_args();
		$this->result = $this->count = null;
		return $this;
	}


	/**
	 * Selects columns to order by.
	 * @param  string|array<string>  $row  column name or array of column names
	 */
	public function orderBy(string|array $row, string $direction = 'ASC'): static
	{
		if (is_array($row)) {
			$this->sorting = $row;
		} else {
			$this->sorting[$row] = $direction;
		}

		$this->result = null;
		return $this;
	}


	/**
	 * Limits number of rows.
	 */
	public function applyLimit(int $limit, ?int $offset = null): static
	{
		$this->limit = $limit;
		$this->offset = $offset;
		$this->result = $this->count = null;
		return $this;
	}


	final public function getConnection(): Connection
	{
		return $this->connection;
	}


	/********************* executing ****************d*g**/


	/**
	 * Returns (and queries) Result.
	 */
	public function getResult(): Result
	{
		if ($this->result === null) {
			$this->result = $this->connection->nativeQuery($this->__toString());
		}

		return $this->result;
	}


	public function getIterator(): ResultIterator
	{
		return $this->getResult()->getIterator();
	}


	/**
	 * Generates, executes SQL query and fetches the single row.
	 * @return ?Row  or what Result::setRowClass() or setRowFactory() says
	 */
	public function fetch(): mixed
	{
		return $this->getResult()->fetch();
	}


	/**
	 * Like fetch(), but returns only first field.
	 * @return mixed  value on success, null if no next record
	 */
	public function fetchSingle(): mixed
	{
		return $this->getResult()->fetchSingle();
	}


	/**
	 * Fetches all records from table.
	 * @return list<Row|mixed[]>
	 */
	public function fetchAll(): array
	{
		return $this->getResult()->fetchAll();
	}


	/**
	 * Fetches all records from table and returns associative tree.
	 * @return mixed[]
	 */
	public function fetchAssoc(string $assoc): array
	{
		return $this->getResult()->fetchAssoc($assoc);
	}


	/**
	 * Fetches all records from table like $key => $value pairs.
	 * @return mixed[]
	 */
	public function fetchPairs(?string $key = null, ?string $value = null): array
	{
		return $this->getResult()->fetchPairs($key, $value);
	}


	/**
	 * Discards the internal cache.
	 */
	public function release(): void
	{
		$this->result = $this->count = $this->totalCount = null;
	}


	/********************* exporting ****************d*g**/


	/**
	 * Returns this data source wrapped in Fluent object.
	 */
	public function toFluent(): Fluent
	{
		return $this->connection->select('*')->from('(%SQL) t', $this->__toString());
	}


	/**
	 * Returns this data source wrapped in DataSource object.
	 */
	public function toDataSource(): self
	{
		return new self($this->__toString(), $this->connection);
	}


	/**
	 * Returns SQL query.
	 */
	public function __toString(): string
	{
		return $this->connection->translate(
			"\nSELECT %n",
			(empty($this->cols) ? '*' : $this->cols),
			"\nFROM %SQL",
			$this->sql,
			"\n%ex",
			$this->conds ? ['WHERE %and', $this->conds] : null,
			"\n%ex",
			$this->sorting ? ['ORDER BY %by', $this->sorting] : null,
			"\n%ofs %lmt",
			$this->offset,
			$this->limit,
		);
	}


	/********************* counting ****************d*g**/


	/**
	 * Returns the number of rows in a given data source.
	 * @return int<0, max>
	 */
	public function count(): int
	{
		if ($this->count === null) {
			$this->count = $this->conds || $this->offset || $this->limit
				? Helpers::intVal($this->connection->nativeQuery(
					'SELECT COUNT(*) FROM (' . $this->__toString() . ') t',
				)->fetchSingle())
				: $this->getTotalCount();
		}

		return max(0, $this->count);
	}


	/**
	 * Returns the number of rows in a given data source.
	 */
	public function getTotalCount(): int
	{
		if ($this->totalCount === null) {
			$this->totalCount = Helpers::intVal($this->connection->nativeQuery(
				'SELECT COUNT(*) FROM ' . $this->sql,
			)->fetchSingle());
		}

		return $this->totalCount;
	}
}
