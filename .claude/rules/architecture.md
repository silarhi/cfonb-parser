---
paths:
    - 'src/**'
    - 'tests/**'
---

# Architecture Notes

- **Pipeline**: a reader builds a `FileParser` with its line parsers (`?FileParser` constructor argument, for tests).
  `FileParser::parse()` normalizes `\r\n` and `\r` to `\n`, skips empty lines at both ends (counted in the line
  numbers of the errors), splits a file without line breaks into records of `LINE_LENGTH` (`chunk_split()`), and
  yields one `Element` per line from the first parser whose `supports()` accepts it (record code + exact length);
  none throws a `ParseException` with the line number, the record code and the length. `parseStream()` gives the
  same results from a stream, read in 64 KiB chunks (a `\r\n` split between two chunks included).
- **Readers assemble records with a state machine** (`build()`, a generator): `01` opens a statement, `04` adds an
  operation, `05` a detail of the last operation, `07` closes and yields it; `31` / `34` / `39` likewise for
  transfers. Since 6.5, a record out of order or a statement or transfer left open at the end throws, in strict and
  non-strict mode alike. `parse()` is `iterator_to_array(iterate())`; `iterateFile()` opens the file at the call
  (`RuntimeException` there) and `FileStream::closeAfter()` closes it at the end, on an exception, or when the
  generator is destroyed. A statement or transfer is yielded complete, before any error that follows it.
- **Strict mode** (`$strict`, default `true`) only changes one thing: non-strict accepts a blank CFONB 120 operation
  reference (`''`). Every other check applies to both.
- **Line parsers** describe a record as an ordered map of `RegexParts` (`LineParser::NUMERIC`, `ALPHA_BLANK`,
  `AMOUNT`…, a length, `matching: false` for the literal record code); `LineParser` compiles one anchored regex and
  `RegexMatch` returns the trimmed fields (`''` → `null`). On a mismatch, `describeMismatch()` re-matches part by part
  to name the first invalid field and its position: only run on failure.
- **Amounts are exact decimal strings.** CFONB 120 amounts end with a sign character (`{`/`A`–`I` credit, `}`/`J`–`R`
  debit) and the record gives the number of decimals; `AmountParser::parseExact()` builds the string through
  `ExactAmount::fromMinorUnits()` (CFONB 240 amounts are cents, `MoneyParser`). The objects store the string;
  `getAmount()` returns a float by default and the string with `true` (`@return ($asString is true ? string : float)`).
  Constructors take `float|string`: `ExactAmount::fromFloat()` writes the fewest decimals (2 to 9) that give the
  float back. Never add floats: `validate()` converts every amount to integer minor units with the largest number of
  decimals among them.
- **Dates**: `DateParser` reads `dmy` with `!`, rejects a zero-filled date (`000000`) and any value that does not
  round-trip (`createFromFormat()` overflows day 32 into the next month); `parseOrNull()` for the only optional date.
- **Messages never hold the line**: it carries account numbers and labels. A `ParseException` about a line keeps it in
  `getRawContent()` (the field, for an amount); the message names the line number, record code, field and position.
  Validation messages leave the values out too.
- **Validation is opt-in**: the readers never call `Statement::validate()` / `Transfer::validate()`. They throw a
  `ValidationException` whose `getCheck()` is a `ValidationCheck`. The bank code is only compared between the two
  balances (banks write another one on some operations); the currency of an operation or a detail is optional.
- **Details and SEPA**: `Line05Parser` keeps positions 49 to 118 untrimmed (`getRawAdditionalInformation()`,
  `@internal`) because some qualifiers hold two fields at fixed offsets (`getAdditionalInformationField()`).
  `SepaInformation` is built on demand from an operation's details (`getSepaInformation()`), by `DetailQualifier`.
- **Objects**: every concrete class is `final` since 6.3; readers, `Account`, `OriginalAmount` and `SepaInformation`
  are also `readonly`. `Operation::withDetails()` returns a copy (readers build operations this way); the setters are
  deprecated, 7.0 makes the objects immutable. `toArray()` + `JsonSerializable` everywhere: snake_case keys, `Y-m-d`
  dates, amounts as exact strings. `Account` computes the RIB key, BBAN and IBAN (`FR` by default).
- **Performance**: `FileParser` walks the content with `strpos()` instead of `explode()`, and `iterateFile()` keeps
  memory flat. Keep per-line work out of the hot loop.
