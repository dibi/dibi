<?php declare(strict_types=1);

/**
 * This file is part of the Dibi, smart database abstraction layer (https://dibi.deegee.dev)
 * Copyright (c) 2005 David Grudl (https://davidgrudl.com)
 */

namespace Dibi\Reflection;

use Dibi;
use function is_string;


/**
 * Reflection metadata class for a database table.
 * @property-read string $name
 * @property-read bool $view
 * @property-read list<Column> $columns
 * @property-read list<string> $columnNames
 * @property-read list<ForeignKey> $foreignKeys
 * @property-read list<Index> $indexes
 * @property-read Index $primaryKey
 */
class Table
{
	private readonly string $name;
	private readonly bool $view;

	/** @var Column[] */
	private array $columns;

	/** @var list<ForeignKey> */
	private array $foreignKeys;

	/** @var Index[] */
	private array $indexes;
	private ?Index $primaryKey = null;


	/** @param  array{name: string, view?: bool}  $info */
	public function __construct(
		private readonly Dibi\Drivers\Engine $reflector,
		array $info,
	) {
		$this->name = $info['name'];
		$this->view = !empty($info['view']);
	}


	public function getName(): string
	{
		return $this->name;
	}


	public function isView(): bool
	{
		return $this->view;
	}


	/** @return Column[] */
	public function getColumns(): array
	{
		$this->initColumns();
		return array_values($this->columns);
	}


	/** @return string[] */
	public function getColumnNames(): array
	{
		$this->initColumns();
		$res = [];
		foreach ($this->columns as $column) {
			$res[] = $column->getName();
		}

		return $res;
	}


	public function getColumn(string $name): Column
	{
		$this->initColumns();
		$l = strtolower($name);
		if (isset($this->columns[$l])) {
			return $this->columns[$l];

		} else {
			throw new Dibi\Exception("Table '$this->name' has no column '$name'.");
		}
	}


	public function hasColumn(string $name): bool
	{
		$this->initColumns();
		return isset($this->columns[strtolower($name)]);
	}


	/** @return list<ForeignKey> */
	public function getForeignKeys(): array
	{
		$this->initForeignKeys();
		return $this->foreignKeys;
	}


	/** @return Index[] */
	public function getIndexes(): array
	{
		$this->initIndexes();
		return $this->indexes;
	}


	public function getPrimaryKey(): ?Index
	{
		$this->initIndexes();
		return $this->primaryKey;
	}


	protected function initColumns(): void
	{
		if (!isset($this->columns)) {
			$this->columns = [];
			foreach ($this->reflector->getColumns($this->name) as $info) {
				$this->columns[strtolower($info['name'])] = new Column($this->reflector, $info);
			}
		}
	}


	protected function initIndexes(): void
	{
		if (!isset($this->indexes)) {
			$this->initColumns();
			$this->indexes = [];
			foreach ($this->reflector->getIndexes($this->name) as $info) {
				$cols = [];
				foreach ($info['columns'] as $name) {
					$cols[] = $this->columns[strtolower($name)];
				}

				$info['columns'] = $cols;
				$this->indexes[strtolower($info['name'])] = new Index($info);
				if (!empty($info['primary'])) {
					$this->primaryKey = $this->indexes[strtolower($info['name'])];
				}
			}
		}
	}


	protected function initForeignKeys(): void
	{
		if (!isset($this->foreignKeys)) {
			$res = [];
			foreach ($this->reflector->getForeignKeys($this->name) as $info) {
				$foreignTable = new self($this->reflector, ['name' => $info['table']]);
				$res[] = new ForeignKey(
					is_string($info['name']) ? $info['name'] : null,
					$foreignTable,
					array_map($this->getColumn(...), $info['local'] ?? []),
					array_map($foreignTable->getColumn(...), $info['foreign'] ?? []),
				);
			}

			$this->foreignKeys = $res;
		}
	}
}
