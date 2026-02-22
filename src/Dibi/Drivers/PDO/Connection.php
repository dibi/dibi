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
use function extension_loaded, in_array, sprintf;


/**
 * The driver for PDO.
 *
 * Driver options:
 *   - dsn => driver specific DSN
 *   - username (or user)
 *   - password (or pass)
 *   - options (array) => driver specific options {@see PDO::__construct}
 *   - resource (PDO) => existing connection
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

			if ($this->connection->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_SILENT) {
				throw new Dibi\DriverException('PDO connection in exception or warning error mode is not supported.');
			}
		} else {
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
		$res = $this->connection->query($sql);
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
		return Helpers::intVal($this->connection->lastInsertId($sequence));
	}


	/**
	 * Begins a transaction (if supported).
	 * @throws Dibi\DriverException
	 */
	public function begin(?string $savepoint = null): void
	{
		if ($savepoint) {
			$this->querySavepoint($savepoint, 'SAVEPOINT', 'SAVE TRANSACTION');

		} elseif (!$this->connection->beginTransaction()) {
			$err = $this->connection->errorInfo();
			throw new Dibi\DriverException("SQLSTATE[$err[0]]: $err[2]", $err[1] ?? 0);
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
		} elseif (!$this->connection->commit()) {
			$err = $this->connection->errorInfo();
			throw new Dibi\DriverException("SQLSTATE[$err[0]]: $err[2]", $err[1] ?? 0);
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

		} elseif (!$this->connection->rollBack()) {
			$err = $this->connection->errorInfo();
			throw new Dibi\DriverException("SQLSTATE[$err[0]]: $err[2]", $err[1] ?? 0);
		}
	}


	private function querySavepoint(string $savepoint, string $command, string $sqlServerCommand = ''): void
	{
		$this->query(match ($this->driverName) {
			'odbc' => throw new Dibi\NotSupportedException('Savepoints are not supported in ODBC.'),
			'sqlsrv', 'dblib', 'mssql' => $sqlServerCommand,
			default => $command,
		} . ' ' . $this->escapeIdentifier($savepoint));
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
			'sqlsrv' => '0x' . bin2hex($value),
			default => $this->quote($value, PDO::PARAM_LOB),
		};
	}


	private function quote(string $value, int $type): string
	{
		$res = $this->connection->quote($value, $type);
		return $res === false
			? throw new Dibi\DriverException('Value cannot be escaped, it is probably not valid in the charset of the connection.')
			: $res;
	}


	public function escapeIdentifier(string $value): string
	{
		return match ($this->driverName) {
			'mysql' => '`' . str_replace('`', '``', $value) . '`',
			'oci', 'pgsql' => '"' . str_replace('"', '""', $value) . '"',
			'sqlite' => strpbrk($value, '[]') === false
				? "[$value]"
				: '`' . str_replace('`', '``', $value) . '`',
			'odbc', 'mssql' => '[' . str_replace(['[', ']'], ['[[', ']]'], $value) . ']',
			'dblib', 'sqlsrv' => '[' . str_replace(']', ']]', $value) . ']',
			default => preg_match('#^[a-z_][a-z0-9_$]*\z#i', $value) // quoted name may be case sensitive
				? $value
				: '"' . str_replace('"', '""', $value) . '"',
		};
	}


	public function escapeBool(bool $value): string
	{
		return $this->driverName === 'pgsql'
			? ($value ? 'TRUE' : 'FALSE')
			: ($value ? '1' : '0');
	}


	public function escapeDate(\DateTimeInterface $value): string
	{
		return $value->format($this->driverName === 'odbc' ? '#m/d/Y#' : "'Y-m-d'");
	}


	public function escapeDateTime(\DateTimeInterface $value): string
	{
		return match ($this->driverName) {
			'odbc' => $value->format('#m/d/Y H:i:s.u#'),
			'mssql', 'dblib', 'sqlsrv' => 'CONVERT(DATETIME2(7), ' . $value->format("'Y-m-d H:i:s.u'") . ')',
			default => $value->format("'Y-m-d H:i:s.u'"),
		};
	}


	public function escapeDateInterval(\DateInterval $value): string
	{
		throw new Dibi\NotImplementedException;
	}


	/**
	 * Encodes string for use in a LIKE statement.
	 */
	public function escapeLike(string $value, int $pos): string
	{
		switch ($this->driverName) {
			case 'mysql':
				$value = ($pos & 1 ? '%' : '') . addcslashes($value, '\%_') . ($pos & 2 ? '%' : '');
				return $this->escapeText($value)
					. ($this->escapeText('\\') === "'\\'" ? " ESCAPE '\\'" : ''); // NO_BACKSLASH_ESCAPES has no default escape character

			case 'oci':
				$value = ($pos & 1 ? '%' : '') . addcslashes($value, '\%_') . ($pos & 2 ? '%' : '');
				return $this->escapeText($value) . " ESCAPE '\\'";

			case 'pgsql':
				$bs = substr($this->quote('\\', PDO::PARAM_STR), 1, -1); // standard_conforming_strings = on/off
				$value = substr($this->quote($value, PDO::PARAM_STR), 1, -1);
				$value = strtr($value, ['%' => $bs . '%', '_' => $bs . '_', '\\' => '\\\\']);
				return ($pos & 1 ? "'%" : "'") . $value . ($pos & 2 ? "%'" : "'");

			case 'sqlite':
				$value = addcslashes(substr($this->quote($value, PDO::PARAM_STR), 1, -1), '%_\\');
				return ($pos & 1 ? "'%" : "'") . $value . ($pos & 2 ? "%'" : "'") . " ESCAPE '\\'";

			case 'odbc':
			case 'mssql':
			case 'dblib':
			case 'sqlsrv':
				$value = strtr($value, ['%' => '[%]', '_' => '[_]', '[' => '[[]']);
				return $this->escapeText(($pos & 1 ? '%' : '') . $value . ($pos & 2 ? '%' : ''));

			default:
				throw new Dibi\NotImplementedException;
		}
	}


	/**
	 * Injects LIMIT/OFFSET to the SQL query.
	 */
	public function applyLimit(string &$sql, ?int $limit, ?int $offset): void
	{
		if ($limit < 0 || $offset < 0) {
			throw new Dibi\NotSupportedException('Negative offset or limit.');
		}

		switch ($this->driverName) {
			case 'mysql':
				if ($limit !== null || $offset) {
					// see http://dev.mysql.com/doc/refman/5.0/en/select.html
					$sql .= ' LIMIT ' . ($limit ?? '18446744073709551615')
						. ($offset ? ' OFFSET ' . $offset : '');
				}

				break;

			case 'pgsql':
				if ($limit !== null) {
					$sql .= ' LIMIT ' . $limit;
				}

				if ($offset) {
					$sql .= ' OFFSET ' . $offset;
				}

				break;

			case 'sqlite':
				if ($limit !== null || $offset) {
					$sql .= ' LIMIT ' . ($limit ?? '-1')
						. ($offset ? ' OFFSET ' . $offset : '');
				}

				break;

			case 'oci':
				if ($offset) {
					// see http://www.oracle.com/technology/oramag/oracle/06-sep/o56asktom.html
					$sql = 'SELECT * FROM (SELECT t.*, ROWNUM AS "__rnum" FROM (' . $sql . ') t '
						. ($limit !== null ? 'WHERE ROWNUM <= ' . ($offset + $limit) : '')
						. ') WHERE "__rnum" > ' . $offset;

				} elseif ($limit !== null) {
					$sql = 'SELECT * FROM (' . $sql . ') WHERE ROWNUM <= ' . $limit;
				}

				break;

			case 'mssql':
			case 'sqlsrv':
			case 'dblib':
				// requires ORDER BY, see https://technet.microsoft.com/en-us/library/gg699618(v=sql.110).aspx
				if ($limit !== null) {
					$sql = sprintf('%s OFFSET %d ROWS FETCH NEXT %d ROWS ONLY', rtrim($sql), $offset, $limit);
				} elseif ($offset) {
					$sql = sprintf('%s OFFSET %d ROWS', rtrim($sql), $offset);
				}

				break;

			case 'odbc':
				if ($offset) {
					throw new Dibi\NotSupportedException('Offset is not supported by this database.');

				} elseif ($limit !== null) {
					$sql = 'SELECT TOP ' . $limit . ' * FROM (' . $sql . ') t';
					break;
				}
				// break omitted
			default:
				throw new Dibi\NotSupportedException('PDO or driver does not support applying limit or offset.');
		}
	}
}
