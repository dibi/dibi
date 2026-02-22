<?php declare(strict_types=1);

/**
 * This file is part of the Dibi, smart database abstraction layer (https://dibi.deegee.dev)
 * Copyright (c) 2005 David Grudl (https://davidgrudl.com)
 */

namespace Dibi\Drivers\PDO;

use Dibi;
use Dibi\{Drivers, Helpers};
use Dibi\Drivers\Engines;
use PDO;
use function extension_loaded, in_array;


/**
 * The driver for PDO.
 *
 * Driver options:
 *   - dsn => driver specific DSN
 *   - username (or user)
 *   - password (or pass)
 *   - options (array) => driver specific options {@see PDO::__construct}
 *   - resource (PDO) => existing connection, in silent or exception error mode
 */
class Connection implements Drivers\Connection
{
	private PDO $connection;
	private ?int $affectedRows;
	private string $driverName;


	/**
	 * @param  array<string, mixed>  $config
	 * @throws Dibi\NotSupportedException
	 */
	public function __construct(array $config)
	{
		if (!extension_loaded('pdo')) {
			throw new Dibi\NotSupportedException("PHP extension 'pdo' is not loaded.");
		}

		$foo = &$config['dsn'];
		$foo = &$config['options'];
		Helpers::alias($config, 'resource', 'pdo');

		if ($config['resource'] instanceof PDO) {
			$this->connection = $config['resource'];
			unset($config['resource'], $config['pdo']);

			if (!in_array($this->connection->getAttribute(PDO::ATTR_ERRMODE), [PDO::ERRMODE_SILENT, PDO::ERRMODE_EXCEPTION], true)) {
				throw new Dibi\DriverException('PDO connection in warning error mode is not supported.');
			}
		} else {
			if (preg_match('~^mysql:(.*;)?\s*charset=gb18030\s*(;|\z)~is', (string) $config['dsn'])) { // PHP does not escape it safely
				throw new Dibi\NotSupportedException('Charset gb18030 is not supported.');
			}

			try {
				$this->connection = new PDO($config['dsn'], $config['username'], $config['password'], $config['options']);
				$this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
			} catch (\PDOException $e) {
				if ($e->getMessage() === 'could not find driver') {
					throw new Dibi\NotSupportedException('PHP extension for PDO is not loaded.');
				}

				throw new Dibi\DriverException($e->getMessage(), $e->getCode());
			}
		}

		$this->driverName = $this->connection->getAttribute(PDO::ATTR_DRIVER_NAME);
	}


	/**
	 * Disconnects from a database.
	 */
	public function disconnect(): void
	{
		unset($this->connection);
	}


	/**
	 * Executes the SQL query.
	 * @throws Dibi\DriverException
	 */
	public function query(string $sql): ?Result
	{
		try {
			$res = $this->connection->query($sql);
		} catch (\PDOException) {
			$res = false;
		}

		if ($res) {
			$this->affectedRows = $res->rowCount();
			return $res->columnCount() ? $this->createResultDriver($res) : null;
		}

		$this->affectedRows = null;

		[$sqlState, $code, $message] = $this->connection->errorInfo();
		$code ??= 0;
		$message = "SQLSTATE[$sqlState]: $message";
		throw match ($this->driverName) {
			'mysql' => Drivers\MySQLi\Connection::createException($message, $code, $sql),
			'oci' => Drivers\OCI8\Connection::createException($message, $code, $sql),
			'pgsql' => Drivers\PgSQL\Connection::createException($message, $sqlState, $sql),
			'sqlite' => Drivers\SQLite3\Connection::createException($message, $code, $sql),
			default => new Dibi\DriverException($message, $code, $sql),
		};
	}


	/**
	 * Gets the number of affected rows by the last INSERT, UPDATE or DELETE query.
	 */
	public function getAffectedRows(): ?int
	{
		return $this->affectedRows;
	}


	/**
	 * Retrieves the ID generated for an AUTO_INCREMENT column by the previous INSERT query.
	 */
	public function getInsertId(?string $sequence): ?int
	{
		return Helpers::intVal($this->call('lastInsertId', $sequence));
	}


	/**
	 * Begins a transaction (if supported).
	 * @throws Dibi\DriverException
	 */
	public function begin(?string $savepoint = null): void
	{
		if ($savepoint) {
			$this->querySavepoint($savepoint, 'SAVEPOINT', 'SAVE TRANSACTION');
		} else {
			$this->call('beginTransaction');
		}
	}


	/**
	 * Commits statements in a transaction.
	 * @throws Dibi\DriverException
	 */
	public function commit(?string $savepoint = null): void
	{
		if ($savepoint) {
			if (!in_array($this->driverName, ['oci', 'sqlsrv', 'dblib', 'mssql'], true)) { // these release it with the transaction
				$this->querySavepoint($savepoint, 'RELEASE SAVEPOINT');
			}
		} else {
			$this->call('commit');
		}
	}


	/**
	 * Rollback changes in a transaction.
	 * @throws Dibi\DriverException
	 */
	public function rollback(?string $savepoint = null): void
	{
		if ($savepoint) {
			$this->querySavepoint($savepoint, 'ROLLBACK TO SAVEPOINT', 'ROLLBACK TRANSACTION');
		} else {
			$this->call('rollBack');
		}
	}


	private function querySavepoint(string $savepoint, string $command, string $sqlServerCommand = ''): void
	{
		$this->query(match ($this->driverName) {
			'odbc' => throw new Dibi\NotSupportedException('Savepoints are not supported in ODBC.'),
			'sqlsrv', 'dblib', 'mssql' => $sqlServerCommand,
			default => $command,
		} . ' ' . $this->getReflector()->escapeIdentifier($savepoint));
	}


	/**
	 * Calls a method of PDO and throws its error in the same way in every error mode.
	 * @throws Dibi\DriverException
	 */
	private function call(string $method, mixed ...$args): mixed
	{
		try {
			$res = $this->connection->$method(...$args);
		} catch (\PDOException $e) {
			if (!$e->errorInfo) { // error of PDO itself, not of the database
				throw new Dibi\DriverException($e->getMessage());
			}

			$res = false;
		}

		if ($res === false) {
			[$sqlState, $code, $message] = $this->connection->errorInfo();
			throw new Dibi\DriverException("SQLSTATE[$sqlState]: $message", $code ?? 0);
		}

		return $res;
	}


	/**
	 * Returns the connection resource.
	 */
	public function getResource(): ?PDO
	{
		return $this->connection ?? null;
	}


	/**
	 * Returns the connection reflector.
	 */
	public function getReflector(): Drivers\Engine
	{
		return match ($this->driverName) {
			'mysql' => new Engines\MySQLEngine($this),
			'oci' => new Engines\OracleEngine($this),
			'pgsql' => new Engines\PostgreSQLEngine($this),
			'sqlite' => new Engines\SQLiteEngine($this),
			'mssql', 'dblib', 'sqlsrv' => new Engines\SQLServerEngine($this),
			default => throw new Dibi\NotSupportedException,
		};
	}


	/**
	 * Result set driver factory.
	 */
	public function createResultDriver(\PDOStatement $result): Result
	{
		return new Result($result, $this->driverName);
	}


	/********************* SQL ****************d*g**/


	/**
	 * Encodes data for use in a SQL statement.
	 */
	public function escapeText(string $value): string
	{
		return match ($this->driverName) {
			'odbc' => "'" . str_replace("'", "''", $value) . "'",
			'sqlsrv' => "N'" . str_replace("'", "''", $value) . "'",
			default => $this->quote($value, PDO::PARAM_STR),
		};
	}


	public function escapeBinary(string $value): string
	{
		return match ($this->driverName) {
			'odbc' => "'" . str_replace("'", "''", $value) . "'",
			'sqlite' => "X'" . bin2hex($value) . "'",
			'sqlsrv' => '0x' . bin2hex($value),
			default => $this->quote($value, PDO::PARAM_LOB),
		};
	}


	private function quote(string $value, int $type): string
	{
		try {
			$res = $this->connection->quote($value, $type);
		} catch (\PDOException) {
			$res = false;
		}

		return $res === false
			? throw new Dibi\DriverException('Value cannot be escaped, it is probably not valid in the charset of the connection.')
			: $res;
	}
}
