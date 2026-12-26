# Transactions

`transaction(callable)` issues a real `BEGIN`/`COMMIT`/`ROLLBACK` only at the outermost
level. A **nested** call creates a savepoint (`dibi_2`, `dibi_3`, … by depth), releases it
on success and rolls back to it on failure, so the outer callback may catch the exception
and go on without the changes of the inner one.

`Connection` keeps two pieces of state: `$transactionDepth` counts the running callbacks,
`$inTransaction` says that a transaction was started, also by a manual `begin()`. That is
why `transaction()` after `begin()` is a savepoint too and does not commit the manual
transaction. A transaction started past `Connection` (`query('BEGIN')`, a foreign
connection resource) is not known to it.

**Traps:**

- A driver without savepoints (ODBC, Firebird) throws `NotSupportedException` from
  `begin($savepoint)`. The nested callback then runs as a mere part of the outer
  transaction: when it fails and the outer callback catches the exception, its changes
  are **committed**.
- The savepoint may be gone before the callback ends: a deadlock rolls back the whole
  transaction and a DDL statement in MySQL commits it. A failed `ROLLBACK TO SAVEPOINT`
  is therefore swallowed in favor of the original exception, and MySQL error 1305
  (savepoint does not exist) is ignored on release.
- Listeners get `Event::BEGIN`, `COMMIT` and `ROLLBACK` for savepoints as well, with the
  name of the savepoint in `$event->sql`.

Manual `begin()`/`commit()`/`rollback()` are **forbidden inside a `transaction()`
callback**: each throws a `LogicException` when `$transactionDepth !== 0`, so the state
can't be desynchronized. Their savepoint argument serves transactions driven by hand.
