# Result & type normalization

Every fetched row is converted DB→PHP in `Result::normalize(array &$row)`, called from
each `fetch()`/`fetchSingle()`. Column types are detected up front (`detectTypes()`, from
the native type via the type cache) as **string constants `Type::*`**, and normalization
is a long `elseif` chain on that type. `native` format (and a `null` type) bypass
conversion entirely.

**`false` from a native fetch is not always the end of data.** The database may fail on a later
row (division by zero, a deadlock, a lost connection), so `fetch()` of a driver tells an error
from the end and throws `DriverException`; otherwise a truncated result would look complete.
Drivers that buffer the whole result (MySQL by default, PostgreSQL) fail already in `query()`.
`OdbcResult` does not distinguish it.

The behaviors that surprise:

- **`Type::Integer`** guards against overflow — if `$value * 1` would become a float, the
  original **string is kept** rather than lose precision. `Type::Float` similarly hand-trims
  zeros/sign and keeps the string for non-representable values. Only a **numeric** string is
  ever kept: anything else is cast, because users put such values in SQL without escaping.
- **`Type::Bool`** is `((bool) $value) && $value !== 'f' && $value !== 'F'` (handles
  PostgreSQL's `'f'`).
- **Datetime/date/time**: `'0000-00…'` (and empty) → **`null`**, so a zero date does not
  become a bogus `DateTime`.
- **`Type::TimeInterval` (a `TIME` column)** becomes a `DateInterval`. Its property `$f`
  **truncates** to microseconds instead of rounding, so a tenth of a microsecond is added;
  without it about one value in a hundred comes out a microsecond lower.
- **JSON** decodes by the configured format (`'string'`/legacy `'native'` → raw text,
  otherwise `json_decode` to array/object). The fallback for an unknown type **throws**.

Note the nullable-string coercion (`%sN`) is a **translator-side** concern (see
translator.md), not a normalize-side one — there is no `normalize` counterpart. Formats
per type come from `Connection::setFormats()`.
