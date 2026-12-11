# CLAUDE.md

This file provides guidance for Claude Code when working on the CFONB Parser project.

## Project Overview

`silarhi/cfonb-parser` (namespace `Silarhi\Cfonb`) is a zero-dependency PHP library that reads French CFONB bank files
(ETEBAC3 layouts) into typed objects: CFONB 120 account statements (`01` old balance, `04` operations, `05` details,
`07` new balance) into `Statement`, CFONB 240 transfer files (`31` header, `34` transactions, `39` total) into
`Transfer`. Published on Packagist under MIT since 2020; the license header credits SILARHI and `@fezfez`. The
archived `silarhi/cfonb-reader` web app was built on it. The default branch is `6.x`: one branch per major (see
**Branches**).

## Tech Stack

- **Language**: PHP 8.2+ (`>=8.2`), `ext-ctype` (`SepaInformation` uses `ctype_digit()`); no Composer dependency
- **Dev**: PHPUnit `^11.5 || ^12.5 || ^13.4` (by PHP version), PHPStan (level max + strict-rules), Psalm
  (`^5.26 || ^6.21 || ^7.30`, error level 1, `psalm_baseline.xml`), PHP CS Fixer, Rector (+ `rector/swiss-knife`),
  composer-normalize, `dg/bypass-finals` (PHPUnit extension: tests mock the `final` classes)
- **Docs**: Starlight with `@silarhi/docs-kit` in `docs/` (own `package.json` and lockfile)
- **Git hooks**: husky + lint-staged at the root (Prettier on md/mdx/yml, PHP CS Fixer on `*.php`,
  `composer normalize` on `composer.json`)

## Repository Structure

```
src/
├── Cfonb120Reader.php   # parse(), iterate(), iterateFile() → Statement; builds statements from the records
├── Cfonb240Reader.php   # Same API → Transfer
├── CfonbReader.php      # Either format, detected by CfonbFormat; parseCfonb120(), parseCfonb240()
├── CfonbFormat.php      # Enum Cfonb120 / Cfonb240: fromContent(), tryFromContent() (record code of the 1st line)
├── OperationCode.php    # Enum of the CFONB operation codes: label(), direction(), swiftCode(), swiftLabel()
├── Direction.php        # Enum Debit, Credit, DebitOrCredit, CreditOrDebit (of an OperationCode)
├── CfonbCodes.php       # Deprecated since 6.7 (array of labels), removed in 7.0
├── Banking/             # The parsed objects: Statement, Balance, Operation, OperationDetail, Transfer, Header,
│                        #   Transaction, Total, SepaInformation, OriginalAmount, Account (RIB key, IBAN),
│                        #   DetailQualifier (enum of the 05 qualifiers), ExactAmount (@internal decimal strings),
│                        #   Element / Noop (@internal: base type of the records, result of an empty line)
├── Contracts/           # ParserInterface (@internal: parse() + supports() of one record type)
├── Exceptions/          # ParseException and subclasses, ValidationCheck enum, *UnavailableException
└── Parser/              # @internal: FileParser (lines → Elements, string or stream), FileStream (open, close
    │                    #   after iterating), LineParser (fixed-width regex of a record), RegexParts, RegexMatch,
    │                    #   AmountParser (sign characters), MoneyParser (CFONB 240 cents), DateParser, EmptyParser
    ├── Cfonb120/        #   Line01Parser, Line04Parser, Line05Parser, Line07Parser, AbstractBalanceParser,
    │                    #   NewBalance (tells a 07 from a 01)
    └── Cfonb240/        #   Line31Parser, Line34Parser, Line39Parser
tests/                   # PHPUnit, mirroring src/; CfonbTestCase (loadFixture(), temporaryFile()); fixtures/
specs/                   # The CFONB specifications (PDF) and error_codes.csv, export-ignored
docs/                    # Starlight site; examples/ (PHP examples + sample files), scripts/render-examples.php,
                         #   src/data/ (generated outputs and operation-codes.json)
```

## Build & Test Commands

```bash
# Install dependencies
composer install
pnpm install # git hooks (husky + lint-staged); docs/ has its own pnpm install

# Run tests
composer test # = vendor/bin/phpunit

# Static analysis (PHPStan level max, then Psalm)
vendor/bin/phpstan analyse
vendor/bin/psalm

# Code style check / fix
vendor/bin/php-cs-fixer fix --dry-run --diff
vendor/bin/php-cs-fixer fix

# Code modernization check (not run by the CI)
vendor/bin/rector process --dry-run

# composer.json validation + normalization check
composer validate --strict
composer normalize --dry-run

# Documentation examples: rewrite docs/src/data/ (drop --check), or fail when out of date (CI)
php docs/scripts/render-examples.php --check

# Lowest dependencies on the lowest PHP, as the CI matrix does (then `composer update` to go back)
PATH=/opt/homebrew/opt/php@8.2/bin:$PATH composer update --prefer-lowest
PATH=/opt/homebrew/opt/php@8.2/bin:$PATH vendor/bin/phpunit
```

`composer.lock` is not committed. pnpm is the package manager (root for the git hooks, `docs/` for the site, each with
its own lockfile): its version is pinned by `packageManager` in `package.json`, and `pnpm-workspace.yaml` lists the
dependencies allowed to run install scripts (`allowBuilds`, empty today).

## CI/CD

- **Laminas CI Matrix Action** (`.github/workflows/continuous-integration.yml`), on pull requests and on pushes to
  `*.x` and `main`: PHPUnit on every supported PHP with the lowest and the latest dependencies; PHPStan, Psalm
  (`psalm.xml`) and PHP CS Fixer once, on the lowest PHP. Rector is not run.
- `.laminas-ci.json`: extension `pcov`; README Linting excluded; PHPUnit excluded on PHP 8.6 and its platform
  requirements ignored (added while 8.6 was a pre-release whose tooling capped PHP at 8.5). Additional checks:
  "Composer validate & normalize" (lowest PHP, locked), "Documentation examples" (`render-examples.php --check`, PHP
  8.5), "PHPStan on the latest PHP" (8.5): ignore an error inline with `@phpstan-ignore`, or in `phpstan.neon` with
  `reportUnmatched: false` when only one of the two PHPStan runs reports it.
- `config.audit.block-insecure: false` in `composer.json`: Composer 2.9 otherwise skips releases with advisories, and
  the lowest-dependencies jobs would silently test newer versions. It only applies when this package is the root.
- The `coverage` job calls `silarhi/.github/.github/workflows/coverage-report.yml@main` with the Clover files of the
  latest-deps PHPUnit jobs; the badge is published to the `badges` branch. The `main branches` ruleset (default
  branch and `refs/heads/*.x`: no deletion, no force push) requires the `CI passed` job, which aggregates `matrix`
  and `qa`.
- Documentation site (`.github/workflows/docs.yml`): the reusable `silarhi/docs-kit` workflow builds `docs/` on pull
  requests touching `docs/**` or `CHANGELOG.md`, and deploys to GitHub Pages on pushes to `6.x` only. The version next
  to the site title comes from the latest dated `CHANGELOG.md` section.
- Renovate (`renovate.json`) targets the default branch only: updates wait 3 days, minor/patch/digest ones are
  automerged, `require-dev` ranges are bumped, `php` is never updated (the floor is a support decision).

## Branches

One branch per major, `2.x` to `6.x`; no `main` branch. The default branch, `6.x`, is the current major: every pull
request, Renovate update and release targets it, and only it deploys the docs (the `docs.yml` push filter, and
`branch: '6.x'` in `docs/astro.config.mjs` for the "Edit page" links). The older branches are kept (the ruleset
forbids deleting them) but dormant: no release was ever cut from one after the next major started, and every tag is
reachable from `6.x`. A fix for an older major would be committed on its branch, released from its head with
`--latest=false`, then merged up (`Merge branch '4.x' into 5.x`, 2023).

Starting 7.0 (the 6.7 deprecations: `CfonbCodes`, the renamed getters, the setters, the float amounts): branch `7.x`
from `6.x`, make it the default branch in the GitHub settings, then replace `6.x` with `7.x` in `.github/workflows/
docs.yml`, `docs/astro.config.mjs`, the README CI badge, `CONTRIBUTING.md` and the `docs/examples` link of
`docs/src/content/docs/getting-started/quick-start.mdx`, and add `docs/src/content/docs/upgrading/7-x.md`. Past
majors did the same (`update main branch to 6.x`, 2025).

## Architecture Notes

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

## Domain Exceptions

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

## Coding Conventions

- `declare(strict_types=1)` everywhere; PSR-4 under `Silarhi\Cfonb\` (tests `Silarhi\Cfonb\Tests\`)
- PHP CS Fixer (`.php-cs-fixer.dist.php`): `@Symfony`, `@Symfony:risky`, the license header with the two copyright
  lines (SILARHI, `@fezfez`), `native_function_invocation` (compiler-optimized), `global_namespace_import` of
  functions. `docs/examples` is excluded: the docs show them as is, without the header
- PHPStan level max + strict-rules on `src/` and `tests/` (a few `unresolvableReturnType` / `nonObject` ignores in
  `tests/`); Psalm level 1 with its baseline; tests use `self::assert*()`
- Rector (`rector.php`): PHP sets from the `php` floor, Composer-based sets, deadCode + codeQuality,
  `ExplicitNullableObjectInstanceRector` skipped
- Enum cases are PascalCase (`OperationCode::TransfersReceived`, `DetailQualifier::PayerName`), never UPPER_SNAKE
- New classes are `final` (`final readonly` when stateless); parsers and helpers are `@internal`
- Deprecations: `@deprecated since 6.x, use … 7.0 removes it` on the docblock (no runtime notice), a "Deprecated"
  CHANGELOG entry, and the replacement available in the same minor

### Dependency Constraints

- **No runtime dependency** besides `ext-ctype`: never add a `require`. An optional integration belongs in another
  package.
- **QA tools** only in `require-dev`; `config.bump-after-update: dev` bumps them after `composer update` (they are the
  only dev dependencies), and Renovate bumps `require-dev` ranges. PHPUnit and Psalm allow several majors, so that
  Composer finds one for each PHP of the matrix, PHP 8.2 included.

## Documentation

Document a change in `docs/`, never by growing the README: the site is https://cfonb-parser.silarhi.dev (Starlight,
`@silarhi/docs-kit`). Always update it when adding or changing public API: the readers, the objects and their getters,
the enums, exception messages, the parsing rules.

1. **`docs/`**: guides (CFONB 120, CFONB 240, recipes, troubleshooting with the error messages), reference (readers,
   objects, operation codes, exceptions), upgrading (`upgrading/6-x.md`, one page per major). A new feature gets a
   `<Since version="X.Y" />` badge; a BC break or a behavior change needing action gets a section in the upgrading page.
2. **Examples with real output**: `docs/examples/*.php` parse the sample files of `docs/examples/` (made-up data only,
   never a real statement). Run `php docs/scripts/render-examples.php` after changing an example or the output of the
   library, and commit `docs/src/data/` (including `operation-codes.json`, dumped from `OperationCode`): the CI runs
   it with `--check`.
3. **`README.md`**: a landing page; touch its features list or quick start only when they change.
4. **`CLAUDE.md`**: Repository Structure, Architecture Notes, Domain Exceptions.
5. **`CHANGELOG.md`**: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Every user-facing change gets an entry
   under the next version, `## [6.8.0] - Unreleased` (next minor, next patch for fixes only, `7.0.0` for a BC break),
   never `[Unreleased]`. Prefix breaking changes with **BC break:** and say what users must change. Skip dependency
   bumps, CI and tooling changes.

## Releases

Follow the `silarhi-package-release` skill. Tags have **no `v` prefix**: `X.Y.Z` (latest `6.7.1`; recent ones are
lightweight, a few old ones such as `5.0.0` annotated), and GitHub release titles are `X.Y.Z` too. Date the CHANGELOG
section and set its link line (`[X.Y.Z]: https://github.com/silarhi/cfonb-parser/compare/A.B.C...X.Y.Z`) in a
`chore(release): X.Y.Z` commit on `6.x`, wait for CI, then create the tag with `gh release create X.Y.Z --target
<full SHA of origin/6.x> --title X.Y.Z --notes-file <the CHANGELOG section body> --latest` (only admins can create
tags: `release tags` ruleset). Packagist updates from the GitHub hook; the docs deploy picks the new version up from
the CHANGELOG.

## Common Patterns

- **Adding a field of a record**: add its `RegexParts` in the line parser (the lengths must still add up to 120 or
  240), a constructor argument and getter on the object (optional arguments at the end, for BC), its `toArray()` key,
  a test with a fixture line, then the reference page in `docs/`.
- **Adding a record type**: a `LineXXParser` extending `AbstractCfonb120Parser` / `AbstractCfonb240Parser`
  (`getSupportedCode()`), registered in the reader's default `FileParser`, and its place in the reader's `build()`
  state machine, with the out-of-order errors.
- **Adding a detail qualifier**: a `DetailQualifier` case with its label, and a getter on `SepaInformation` when it
  carries SEPA data.
- **Adding an operation code**: a case and its `DATA` entry in `OperationCode`, then run `render-examples.php` to
  update `operation-codes.json`.
