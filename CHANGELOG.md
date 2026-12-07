# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [6.7.1] - 2026-11-27

### Fixed

- `ext-ctype` is required: `SepaInformation` reads its amounts and rates with `ctype_digit()`, and nothing installed
  the extension or its polyfill

## [6.7.0] - 2026-11-26

### Added

- SEPA information, decoded from the `05` detail records by their qualifier (CFONB, _Evolutions du relevé de compte 120
  caractères_, version 2.0): `Operation::getSepaInformation()` returns a `SepaInformation` with the payer, the
  beneficiary, the ultimate debtor and creditor (names, identifiers and their types), the remittance information (the
  `LCC` and `LC2` lines joined, up to 140 characters), the structured remittance information, the end-to-end reference
  and the purpose, the remittance and transaction references, the original amount and exchange rate of a transfer
  (`OriginalAmount`), the accounts, and the mandate reference and sequence type of a direct debit. Each getter is `null`
  when the bank sends no detail record of its qualifier
- `Operation::getFullLabel()`: the label followed by the `LIB` detail lines. `Operation::getDetailsByQualifier()` and
  `Operation::getDetail()` find the details of a qualifier, given as a string or a `DetailQualifier` enum, the 18
  qualifiers of the CFONB with their French labels
- `OperationDetail::getDetailQualifier()`, `OperationDetail::getAdditionalInformationField()` (a field of the
  additional information at a fixed offset, for the qualifiers that hold two), and `OperationDetail::getOperationCode()`
- The `OperationCode` enum, the CFONB operation codes of `CfonbCodes::$codes` with `label()`, `direction()` (a
  `Direction` enum: `Debit`, `Credit`, `DebitOrCredit`, `CreditOrDebit`), `swiftCode()` and `swiftLabel()`.
  `Operation::getOperationCode()` returns the case of an operation, `null` for a code the CFONB does not define
- `Account`, built by `Statement::getAccount()`, `Balance::getAccount()` and `Operation::getAccount()`: the bank code,
  desk code and account number, with the RIB key (`getRibKey()`), the BBAN and the IBAN (`getIban()`,
  `getFormattedIban()`; `FR` by default, `MC` for Monaco)
- `CfonbReader::parse()` reads a CFONB 120 or a CFONB 240 file, detected by the record code of its first line with the
  new `CfonbFormat` enum (`CfonbFormat::fromContent()`, `tryFromContent()`)
- `Cfonb120Reader::iterate()` and `Cfonb240Reader::iterate()` yield the statements and transfers one by one, each as soon
  as its closing record is read. `iterateFile()` reads a file line by line, so that the memory used does not grow with
  the size of the file, and throws a `RuntimeException` when the file cannot be opened
- `toArray()` and `JsonSerializable` on `Statement`, `Balance`, `Operation`, `OperationDetail`, `Transfer`, `Header`,
  `Transaction`, `Total`, `SepaInformation`, `OriginalAmount` and `Account`: snake_case keys, dates as `Y-m-d`, amounts
  as exact decimal strings
- Constructors that build a statement, a transfer or an operation at once: `new Statement($oldBalance, $newBalance,
$operations)`, `new Transfer($header, $transactions, $total)`, and the details as the last argument of `Operation`.
  `Operation::withDetails()` returns a copy with other details. The readers build them this way
- `Transaction::getCurrencyIndex()`, `Transaction::getAmount()`, `Total::getAmount()` and
  `OperationDetail::getAdditionalInformation()`, the names of the getters they replace (see Deprecated)

### Changed

- `parse()` returns a list (`list<Statement>`, `list<Transfer>`) for static analysis, and `getOperations()`,
  `getDetails()` and `getTransactions()` too: the values are the same

### Fixed

- The label of the operation code `A5` is "Prélèvements SEPA – reversements émis (par le créancier ou sa banque)": it
  was the label of `A6`, the business-to-business (_interentreprises_) one

### Deprecated

7.0 removes them:

- `CfonbCodes`: use the `OperationCode` enum, `OperationCode::tryFrom($code)?->label()`
- `Transaction::getCurIndex()`, `Transaction::getTransactionAmount()`, `Total::getTotalAmount()` and
  `OperationDetail::getAdditionalInformations()`: use `getCurrencyIndex()`, `getAmount()` and
  `getAdditionalInformation()`
- The setters of the parsed objects, which 7.0 makes immutable: `Statement::setOldBalance()`, `setNewBalance()` and
  `addOperation()`, `Transfer::setHeader()`, `addTransaction()` and `setTotal()`, `Operation::addDetails()`. Pass the
  values to the constructors, or use `Operation::withDetails()`

## [6.6.0] - 2026-10-29

### Added

- `Statement::validate()` and `Transfer::validate()` check the consistency of a statement or a transfer, which the
  readers do not: they throw a `ValidationException` (a `ParseException`) whose `getCheck()` tells which
  `ValidationCheck` failed. Opt-in: call them on the statements and transfers you need to trust
    - CFONB 120: the `07` new balance, the `04` operations and their `05` details belong to the account of the `01` old
      balance (desk code, account number, currency; bank code between the two balances only), and the new balance is
      the old balance plus the operations
    - CFONB 240: the `39` total belongs to the account of the `31` header (bank code, counter code, account number,
      currency index), the `34` transactions have its currency index, and the total is the sum of the transactions
    - The amounts are added as integers in minor units, never as floats
- Exact amounts, as decimal strings: pass `true` to `Balance::getAmount()`, `Operation::getAmount()`,
  `Transaction::getTransactionAmount()` and `Total::getTotalAmount()`. `getAmount(true)` is `"-22.79"`, with the
  number of decimals of the line (`"1669565"` with 0 decimals), ready for a `DECIMAL` column or bcmath; the float loses
  cents, `(int) (0.29 * 100)` being `28`. The return type follows the argument for PHPStan and Psalm (`float` by
  default, `string` with `true`). The objects keep the amount as this string and compute the float from it, the same
  float as before. Their constructors take the amount as `float|string`: a float becomes the decimal string that gives
  it back, `1669.565` staying `"1669.565"`, and a string that is not a decimal throws an `InvalidArgumentException`
- `ParseException::getRawContent()`: the line (or, for an amount, the field) that failed to parse, now kept out of the
  message

### Changed

- The messages of a `ParseException` no longer hold the line that failed, which holds account numbers and labels and
  ended up in logs and error pages. Code matching the full message must be updated; the beginning of the messages is
  unchanged:
    - `Unable to find a parser for the line :` + the line is now `Unable to find a parser for the line 3: record code "04", 119 characters`
    - `Regex does not match the line "…"` is now `Regex does not match the line: the field "amount" at position 91 is invalid`
    - `Unable to parse amount "…"` is now `Unable to parse amount: its last character "…" is not a sign character`

### Deprecated

- The float returned by `getAmount()`, `getTransactionAmount()` and `getTotalAmount()` without an argument: 7.0 returns
  the exact decimal string only. Pass `true` to get it now

## [6.5.0] - 2026-10-13

### Upgrade note

**6.5 rejects files that 6.4 accepted.** The record order of CFONB 120 and 240 files and the dates are now checked, in
strict and non-strict mode alike: a file whose records are out of order, or that holds a zero-filled or out-of-range
mandatory date, now throws a `ParseException` where 6.4 returned wrong data silently. `$strict = false` does not restore
the 6.4 behaviour. Before upgrading, parse a sample of the files you receive with 6.5 and catch `ParseException`: the
[troubleshooting guide](https://cfonb-parser.silarhi.dev/guides/troubleshooting/) lists the new messages.

### Changed

Files that parsed with 6.4 can now throw a `ParseException`: every case below used to return wrong data silently.

- A zero-filled date (`000000`) now throws `Unable to parse date "000000": the date is zero-filled (empty), but this field is mandatory`, in strict and non-strict mode alike. Some banks write a date they do not have, e.g. the value date of an operation, as zeros: 6.4 read it as 30 November 1999. The CFONB 120 dates, the value date included, are mandatory, so their getters stay non-nullable: fix the file, or replace the date before parsing it. The CFONB 240 initial transaction settlement date, the only optional date, is `null` instead (see Fixed)
- An out-of-range date (e.g. day 32 or month 13) now throws a `ParseException` instead of overflowing into the next month
- CFONB 120: the records of a statement must come in the order `01` old balance, `04` operations with their `05` details, `07` new balance, in strict and non-strict mode alike. 6.4 paired the balance lines by their order, not by their code, so a `07` before any `01` became the old balance of a statement; it now throws, as does a `04` operation before any `01` (6.4 added it to the next statement), a `01` while a statement is still open (6.4 made it the new balance) and a statement still open at the end of the file (6.4 dropped it)
- CFONB 240: a `34` or `39` record after a `39` total and before the next `31` header now throws a `ParseException` instead of being attached to the closed transfer
- CFONB 240: a `31` header while a transfer is still open, or a transfer still open at the end of the file, now throws a `ParseException` instead of the transfer being dropped

### Fixed

- CFONB 120: an amount with 0 decimals (position 20) is now parsed as an integer instead of a garbage value
- CFONB 240: a `34` or `39` record before any `31` header now reports the missing header
- CFONB 240: a zero-filled initial transaction settlement date (`000000`) is now `null`, like a blank one, instead of 30 November 1999

### Added

- Support `\r` (classic Mac OS) line endings

## [6.4.2] - 2026-10-12

### Changed

- 6.4.2: CFONB 120 and 240 parsing is about 20% faster, with 12–17% less peak memory, and gives the same results

## [6.4.1] - 2026-10-01

6.4.0 and 6.4.1 hold no change to the library itself: same code as 6.3, development tooling only.

## [6.4.0] - 2026-01-29

6.4.0 and 6.4.1 hold no change to the library itself: same code as 6.3, development tooling only.

## [6.3.0] - 2026-01-29

### Changed

- [BC] Every class is now `final`: the `Banking` objects (`Statement`, `Balance`, `Operation`, `OperationDetail`,
  `Transfer`, `Header`, `Transaction`, `Total`), `CfonbCodes` and the readers, which are also `readonly`
  (`final readonly class Cfonb120Reader`, `Cfonb240Reader` and `CfonbReader`). Wrap them instead of extending them

## [6.2.1] - 2025-12-26

### Fixed

- 6.2.1: CFONB 120: `Operation::getBankOperationReference()` accepts any character, not only letters, digits and
  spaces: a reference holding e.g. `-` or `/` no longer makes the `04` line fail to parse

## [6.1.0] - 2025-03-17

### Added

- CFONB 120: `Operation::getBankOperationReference()`, the bank operation reference (positions 105 to 120 of the `04`
  line) that identifies an operation, `null` when blank

## [6.0.0] - 2025-01-06

### Removed

- Drop support for php 8.1

## [5.1.0] - 2024-11-11

### Added

- PHP 8.4 support: `composer.json` requires PHP `>=8.1` instead of a list of versions

### Fixed

- Files with Windows line endings (CRLF) are parsed: `FileParser` turns `\r\n` into `\n` before splitting the lines (#270)

## [5.0.0] - 2023-12-02

### Added

- Add a strict mode parameter

## [4.1.0] - 2023-09-14

### Added

- PHP 8.3 support

## [4.0.0] - 2023-04-03

### Changed

- Bump minimal php version to 8.1

## [3.0.0] - 2022-10-17

### Changed

- Bump minimal php version to 8.0

## [2.2.0] - 2022-02-15

### Changed

- The `ParseException` thrown when a line does not match its format quotes the line: `Regex does not match the line "…"`

### Fixed

- A `01` line (old balance) whose unused zones before and after the currency code are filled is parsed instead of
  rejected

## [2.1.2] - 2021-08-19

### Fixed

- A `05` line (operation detail) with empty additional information is parsed:
  `OperationDetail::getAdditionalInformations()` returns `null` (#22)
- A `01` line (old balance) whose reserved characters 8 to 11 are filled is parsed instead of rejected (#21)

## [2.1.1] - 2021-05-10

### Added

- `Cfonb120Reader` and `Cfonb240Reader` take an optional `FileParser`, to read files with a parser of your own

## [2.1.0] - 2021-02-01

### Added

- CFONB 240 files: `Cfonb240Reader` reads their transfers (#12)
- `CfonbReader`, with `parseCfonb120()` and `parseCfonb240()` (#14)
- `FileParser`, which splits a file into the lines the readers parse (#11)

## [2.0.1] - 2021-01-29

### Removed

- **BC break:** `AbstractReader`: `Cfonb120Reader` no longer extends it

## [2.0.0] - 2020-12-04

### Added

- PHP 8 support
- `Statement::hasOldBalance()` and `Statement::hasNewBalance()`

### Changed

- **BC break:** `Cfonb120Reader::parse()` takes a `string` and returns the statements; `getStatements()` is removed
- **BC break:** `Balance`, `Operation` and `OperationDetail` are built by their constructors and have no setters any more
- **BC break:** `Statement::getOldBalance()` and `Statement::getNewBalance()` return a `Balance`, and throw a
  `BalanceUnavailableException` when the statement has none, instead of returning `null`
- **BC break:** `Operation::getDetails()` returns all the details of the operation, and `getAllDetails()` is removed;
  `addDetails()` replaces `setDetails()`

### Fixed

- A CFONB 120 file without line breaks, as CIC sends them, is split into 120-character lines and parsed

## [1.1.0] - 2020-10-13

### Changed

- An operation can have several `05` lines (operation details): `Operation::getAllDetails()` returns them all, and
  `Operation::getDetails()` the first one. A second detail no longer throws a `ParseException`
- Empty lines are skipped
- The `ParseException` thrown for a line no parser reads quotes the line between `"` instead of `###`

### Fixed

- A `01` line (old balance) whose last 50 reserved characters are filled is parsed instead of rejected (#1)

## [1.0.2] - 2020-04-23

### Fixed

- A `05` line (operation detail) is attached to the operation right above it, instead of the first operation with the
  same internal code; `Statement::getOperation()` is removed

## [1.0.1] - 2020-04-23

### Fixed

- An operation with an empty exempt code is parsed: `Operation::getExemptCode()` returns `null`

## [1.0.0] - 2020-04-17

### Added

- `Cfonb120Reader`, which reads CFONB 120 bank statements into `Statement`, `Balance`, `Operation` and
  `OperationDetail` objects, with their dates as `DateTimeImmutable`

[6.7.1]: https://github.com/silarhi/cfonb-parser/compare/6.7.0...6.7.1
[6.7.0]: https://github.com/silarhi/cfonb-parser/compare/6.6.0...6.7.0
[6.6.0]: https://github.com/silarhi/cfonb-parser/compare/6.5.0...6.6.0
[6.5.0]: https://github.com/silarhi/cfonb-parser/compare/6.4.2...6.5.0
[6.4.2]: https://github.com/silarhi/cfonb-parser/compare/6.4.1...6.4.2
[6.4.1]: https://github.com/silarhi/cfonb-parser/compare/6.4.0...6.4.1
[6.4.0]: https://github.com/silarhi/cfonb-parser/compare/6.3.0...6.4.0
[6.3.0]: https://github.com/silarhi/cfonb-parser/compare/6.2.1...6.3.0
[6.2.1]: https://github.com/silarhi/cfonb-parser/compare/6.1.0...6.2.1
[6.1.0]: https://github.com/silarhi/cfonb-parser/compare/6.0.0...6.1.0
[6.0.0]: https://github.com/silarhi/cfonb-parser/compare/5.1.0...6.0.0
[5.1.0]: https://github.com/silarhi/cfonb-parser/compare/5.0.0...5.1.0
[5.0.0]: https://github.com/silarhi/cfonb-parser/compare/4.1.0...5.0.0
[4.1.0]: https://github.com/silarhi/cfonb-parser/compare/4.0.0...4.1.0
[4.0.0]: https://github.com/silarhi/cfonb-parser/compare/3.0.0...4.0.0
[3.0.0]: https://github.com/silarhi/cfonb-parser/compare/2.2.0...3.0.0
[2.2.0]: https://github.com/silarhi/cfonb-parser/compare/2.1.2...2.2.0
[2.1.2]: https://github.com/silarhi/cfonb-parser/compare/2.1.1...2.1.2
[2.1.1]: https://github.com/silarhi/cfonb-parser/compare/2.1.0...2.1.1
[2.1.0]: https://github.com/silarhi/cfonb-parser/compare/2.0.1...2.1.0
[2.0.1]: https://github.com/silarhi/cfonb-parser/compare/2.0.0...2.0.1
[2.0.0]: https://github.com/silarhi/cfonb-parser/compare/1.1.0...2.0.0
[1.1.0]: https://github.com/silarhi/cfonb-parser/compare/1.0.2...1.1.0
[1.0.2]: https://github.com/silarhi/cfonb-parser/compare/1.0.1...1.0.2
[1.0.1]: https://github.com/silarhi/cfonb-parser/compare/1.0.0...1.0.1
[1.0.0]: https://github.com/silarhi/cfonb-parser/releases/tag/1.0.0
