---
title: Upgrading from 5.x to 6.0
description: What breaks moving from 5.x to 6.0, and the changes of the 6.x minors that need an action from you.
sidebar:
    label: From 5.x to 6.0
---

6.0 only raises the PHP requirement. The 6.x minors then made the classes `final` (6.3), checked the order of the
records and the dates (6.5), and took the failing line out of the exception messages (6.6): read their sections below
before upgrading past them. Upgrade to the latest 6.x in one step:

```bash
composer require silarhi/cfonb-parser:^6.7
```

## 6.0: PHP 8.2

6.0 requires PHP 8.2 or later, where 5.x ran on PHP 8.1. Its API is the one of 5.1: upgrade PHP, then the library.

## 6.3: final classes

Every class is `final` since 6.3: the objects of `Silarhi\Cfonb\Banking`, `CfonbCodes`, and the readers, which are also
`readonly`. A class extending one of them fails to load: wrap it instead.

Before:

```php
// src/Bank/StatementReader.php
namespace App\Bank;

use Silarhi\Cfonb\Banking\Statement;
use Silarhi\Cfonb\Cfonb120Reader;

class StatementReader extends Cfonb120Reader
{
    /** @return Statement[] */
    public function parseFile(string $path): array
    {
        return $this->parse(file_get_contents($path));
    }
}
```

After:

```php
// src/Bank/StatementReader.php
namespace App\Bank;

use Silarhi\Cfonb\Banking\Statement;
use Silarhi\Cfonb\Cfonb120Reader;

final readonly class StatementReader
{
    public function __construct(
        private Cfonb120Reader $reader = new Cfonb120Reader(),
    ) {
    }

    /** @return list<Statement> */
    public function parseFile(string $path): array
    {
        return $this->reader->parse(file_get_contents($path));
    }
}
```

## 6.5: stricter parsing

6.5 rejects files that 6.4 accepted: it throws a `ParseException` where 6.4 returned wrong data silently, in strict and
non-strict mode alike. `$strict = false` does not restore the 6.4 behavior.

- The records of a CFONB 120 statement must come in the order `01` old balance, `04` operations with their `05`
  details, `07` new balance. 6.4 paired the balance lines by their position, attached an operation before any `01` to
  the next statement, and dropped a statement left open at the end of the file.
- A CFONB 240 transaction or total outside a transfer, a `31` header while a transfer is still open, and a transfer left
  open at the end of the file throw too.
- A mandatory date written as zeros (`000000`), or that does not exist (day `32`, month `13`), throws. 6.4 read
  `000000` as 30 November 1999 and rolled an invalid date over to the next month.
- The CFONB 240 `Transaction::getInitialTransactionSettlementDate()`, the only optional date, is `null` when
  zero-filled, like a blank one, instead of 30 November 1999.

Before upgrading, parse a sample of the files you receive with 6.5, and make sure your code handles the exception:

```php
// import-statements.php
use Silarhi\Cfonb\Cfonb120Reader;
use Silarhi\Cfonb\Exceptions\ParseException;

$reader = new Cfonb120Reader();

try {
    $statements = $reader->parse(file_get_contents('statements.txt'));
} catch (ParseException $e) {
    // Since 6.5: a record out of order, or a zero-filled or invalid date
    echo 'Rejected file: ' . $e->getMessage() . "\n";
}
```

The new messages are listed in [troubleshooting](/guides/troubleshooting/#common-parsing-errors). A bank that writes a
value date as zeros sends a file 6.5 cannot read: fix the date in the file before parsing it.

## 6.6: exception messages

The messages of a `ParseException` no longer hold the line that failed, which holds account numbers and labels. Code
matching a full message, or reading the line from it, must change:

| Before 6.6                                      | Since 6.6                                                                     |
| ----------------------------------------------- | ----------------------------------------------------------------------------- |
| `Unable to find a parser for the line :` + line | `Unable to find a parser for the line 3: record code "04", 119 characters`    |
| `Regex does not match the line "…"`             | `Regex does not match the line: the field "amount" at position 91 is invalid` |
| `Unable to parse amount "…"`                    | `Unable to parse amount: its last character "…" is not a sign character`      |

Get the line with `getRawContent()` instead of parsing the message.

Before:

```php
// import-statements.php
use Silarhi\Cfonb\Cfonb120Reader;
use Silarhi\Cfonb\Exceptions\ParseException;

try {
    $statements = (new Cfonb120Reader())->parse(file_get_contents('statements.txt'));
} catch (ParseException $e) {
    // "Unable to find a parser for the line :", a line break, then the line in quotes
    $line = trim(substr($e->getMessage(), strpos($e->getMessage(), "\n") + 1), '"');
}
```

After:

```php
// import-statements.php
use Silarhi\Cfonb\Cfonb120Reader;
use Silarhi\Cfonb\Exceptions\ParseException;

try {
    $statements = (new Cfonb120Reader())->parse(file_get_contents('statements.txt'));
} catch (ParseException $e) {
    // null when the error is not about a single line
    $line = $e->getRawContent();
}
```

6.6 also deprecates the float returned by `getAmount()` without an argument, and by `getTransactionAmount()` and
`getTotalAmount()`: 7.0 returns the exact decimal string only. Pass `true` to get it now:

```php
// import-statements.php
use Silarhi\Cfonb\Cfonb120Reader;

foreach ((new Cfonb120Reader())->iterateFile('statements.txt') as $statement) {
    foreach ($statement->getOperations() as $operation) {
        // Before: a float, which 7.0 changes to a string
        $amount = $operation->getAmount();

        // After: the exact decimal string, "-22.79"
        $amount = $operation->getAmount(true);
    }
}
```

## 6.7: deprecations

6.7 deprecates the API that 7.0 removes. The deprecated methods are marked `@deprecated`, which your IDE and the
deprecation rules of PHPStan or Psalm report; nothing is triggered at runtime.

| Deprecated                                                        | Replacement                                                                        |
| ----------------------------------------------------------------- | ---------------------------------------------------------------------------------- |
| `CfonbCodes::$codes[$code]['label']`                              | `OperationCode::tryFrom($code)?->label()`                                          |
| `Transaction::getCurIndex()`                                      | `Transaction::getCurrencyIndex()`                                                  |
| `Transaction::getTransactionAmount()`                             | `Transaction::getAmount()`                                                         |
| `Total::getTotalAmount()`                                         | `Total::getAmount()`                                                               |
| `OperationDetail::getAdditionalInformations()`                    | `OperationDetail::getAdditionalInformation()`                                      |
| `Statement::setOldBalance()`, `setNewBalance()`, `addOperation()` | `new Statement($oldBalance, $newBalance, $operations)`                             |
| `Transfer::setHeader()`, `addTransaction()`, `setTotal()`         | `new Transfer($header, $transactions, $total)`                                     |
| `Operation::addDetails()`                                         | The details as the last argument of the constructor, or `Operation::withDetails()` |

The setters only matter to code that builds the objects by hand, e.g. in tests:

```php
// tests/Bank/StatementFixtures.php
use Silarhi\Cfonb\Banking\Statement;

// ... $oldBalance and $newBalance (Balance), $operation (Operation)

// Before
$statement = new Statement();
$statement->setOldBalance($oldBalance);
$statement->addOperation($operation);
$statement->setNewBalance($newBalance);

// After
$statement = new Statement($oldBalance, $newBalance, [$operation]);
```

6.7.1 requires the `ctype` extension (`ext-ctype`), enabled by default in PHP: Composer refuses to install it on a PHP
built without it.
