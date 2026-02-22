<?php declare(strict_types=1);

/**
 * This file is part of the Dibi, smart database abstraction layer (https://dibi.deegee.dev)
 * Copyright (c) 2005 David Grudl (https://davidgrudl.com)
 */

namespace Dibi\Drivers\SQLSrv;

use Dibi;
use Dibi\Drivers;
use function is_resource;


/**
 * The driver for Microsoft SQL Server and SQL Azure result set.
 */
class Result implements Drivers\Result
{
	/** @see https://learn.microsoft.com/en-us/sql/connect/php/sqlsrv-field-metadata */
	private const NativeTypes = [
		-155 => 'datetimeoffset',
		-154 => 'time',
		-152 => 'xml',
		-151 => 'udt',
		-150 => 'sql_variant',
		-11 => 'uniqueidentifier',
		-10 => 'ntext',
		-9 => 'nvarchar',
		-8 => 'nchar',
		-7 => 'bit',
		-6 => 'tinyint',
		-5 => 'bigint',
		-4 => 'image',
		-3 => 'varbinary',
		-2 => 'binary',
		-1 => 'text',
		1 => 'char',
		2 => 'numeric',
		3 => 'decimal',
		4 => 'int',
		5 => 'smallint',
		6 => 'float',
		7 => 'real',
		12 => 'varchar',
		91 => 'date',
		93 => 'datetime',
	];


	public function __construct(
		/** @var resource */
		private $resultSet,
	) {
	}


	/**
	 * Returns the number of rows in a result set.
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
		$row = sqlsrv_fetch_array($this->resultSet, $assoc ? SQLSRV_FETCH_ASSOC : SQLSRV_FETCH_NUMERIC);
		if ($row === false) {
			$info = sqlsrv_errors();
			throw new Dibi\DriverException($info[0]['message'] ?? 'Unknown error.', $info[0]['code'] ?? 0);
		}

		return $row;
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
		sqlsrv_free_stmt($this->resultSet);
	}


	/**
	 * Returns metadata for all columns in a result set.
	 */
	public function getResultColumns(): array
	{
		$columns = [];
		foreach ((array) sqlsrv_field_metadata($this->resultSet) as $fieldMetadata) {
			$type = self::NativeTypes[$fieldMetadata['Type']] ?? (string) $fieldMetadata['Type'];
			$columns[] = [
				'name' => $fieldMetadata['Name'],
				'fullname' => $fieldMetadata['Name'],
				'nativetype' => $type,
				'type' => $type === 'bit' ? Dibi\Type::Bool : null,
			];
		}

		return $columns;
	}


	/**
	 * Returns the result set resource.
	 * @return resource|null
	 */
	public function getResultResource(): mixed
	{
		return is_resource($this->resultSet) ? $this->resultSet : null;
	}


	/**
	 * Decodes data from result set.
	 */
	public function unescapeBinary(string $value): string
	{
		return $value;
	}
}
