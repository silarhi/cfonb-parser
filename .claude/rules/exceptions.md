---
paths:
    - 'src/**'
    - 'tests/**'
    - 'docs/src/content/docs/reference/exceptions.mdx'
    - 'docs/src/content/docs/guides/troubleshooting.mdx'
    - 'docs/examples/troubleshooting-*.php'
---

# Domain Exceptions

All are in `Silarhi\Cfonb\Exceptions` and extend `RuntimeException`; there is no marker interface. Catching
`ParseException` covers every parsing and validation error.

| Exception                         | Extends            | Thrown                                                      |
| --------------------------------- | ------------------ | ----------------------------------------------------------- |
| `ParseException`                  | `RuntimeException` | Line not parsable, records out of order, `fromContent()`    |
| `ValidationException`             | `ParseException`   | `validate()` of a statement or transfer: `getCheck()`       |
| `ValueOfKeyIsNotAStringException` | `ParseException`   | Blank required field                                        |
| `ValueOfKeyIsNotNumericException` | `ParseException`   | Blank numeric field                                         |
| `KeyDoesNotExistException`        | `ParseException`   | Internal error of a line parser (unknown field name)        |
| `BalanceUnavailableException`     | `RuntimeException` | Balance getter of a statement built by hand without it      |
| `HeaderUnavailableException`      | `RuntimeException` | `Transfer::getHeader()`, transfer built by hand without one |
| `TotalUnavailableException`       | `RuntimeException` | `Transfer::getTotal()`, transfer built by hand without one  |

PHP's own: `RuntimeException` from `iterateFile()` (file missing or unreadable), `InvalidArgumentException` from
the object constructors (amount not a decimal, non-finite float, malformed `Account` / `OriginalAmount` field) and
`Account::getIban()` (country code). A parse error is a `ParseException` (or subclass), never a bare SPL exception.
