<?php declare(strict_types=1);

/**
 * This file is part of the Dibi, smart database abstraction layer (https://dibi.deegee.dev)
 * Copyright (c) 2005 David Grudl (https://davidgrudl.com)
 */

namespace Dibi\Reflection;


/**
 * Reflection metadata class for a foreign key.
 * @property-read ?string $name
 * @property-read Table $foreignTable
 * @property-read list<Column> $localColumns
 * @property-read list<Column> $foreignColumns
 */
class ForeignKey
{
	public function __construct(
		private readonly ?string $name,
		private readonly Table $foreignTable,
		/** @var  list<Column> */
		private readonly array $localColumns,
		/** @var  list<Column> */
		private readonly array $foreignColumns,
	) {
	}


	/**
	 * Returns null in SQLite, which does not provide the name.
	 */
	public function getName(): ?string
	{
		return $this->name;
	}


	public function getForeignTable(): Table
	{
		return $this->foreignTable;
	}


	/** @return list<Column> */
	public function getLocalColumns(): array
	{
		return $this->localColumns;
	}


	/**
	 * Returns columns of the foreign table in the order of the local ones.
	 * @return list<Column>
	 */
	public function getForeignColumns(): array
	{
		return $this->foreignColumns;
	}
}
