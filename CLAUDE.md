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
  (`^5.26 || ^6.21 || ^7.39`, error level 1, `psalm_baseline.xml`), PHP CS Fixer, Rector (+ `rector/swiss-knife`),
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

## Topic Rules

Detailed conventions live in `.claude/rules/` and load automatically when a matching file is read. When planning or
starting something new before opening such a file, read the rule first.

| Rule                   | Covers                                                                                | Loads with                                                               |
| ---------------------- | ------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| `architecture.md`      | Pipeline, state machine, strict mode, line parsers, amounts, dates, messages, objects | `src`, `tests`                                                           |
| `exceptions.md`        | Domain exceptions, what throws them, PHP's own exceptions                             | `src`, `tests`, `reference/exceptions.mdx`, `guides/troubleshooting.mdx` |
| `common-patterns.md`   | Adding a field, a record type, a detail qualifier, an operation code                  | `src/Parser`, `src/Banking`, readers, `OperationCode`, their tests, …    |
| `php-conventions.md`   | Coding conventions, CS Fixer / PHPStan / Psalm / Rector, dependency constraints       | `src`, `tests`, `docs/examples/*.php`, QA configs, `composer.json`       |
| `documentation.md`     | Docs site, examples with real output, README, CHANGELOG                               | `docs/src`, `docs/examples`, `docs/scripts`, `README.md`, `CHANGELOG.md` |
| `ci.md`                | Laminas CI matrix, `.laminas-ci.json`, coverage, rulesets, docs workflow, Renovate    | `.github`, `.laminas-ci.json`, `renovate.json`, `phpstan.neon`, …        |
| `branches-releases.md` | One branch per major, starting 7.x, release steps and tags                            | `CHANGELOG.md`, `CONTRIBUTING.md`, `docs.yml`, `astro.config.mjs`, …     |

Applies everywhere, even outside those paths:

- **Public API changes** (readers, objects and getters, enums, exception messages, parsing rules) update `docs/` and
  get a `CHANGELOG.md` entry under `## [X.Y.Z] - Unreleased`; rerun `php docs/scripts/render-examples.php` when an
  output changes (see `documentation.md`).
- **No runtime dependency** besides `ext-ctype`; new classes are `final`, parsers and helpers `@internal` (see
  `php-conventions.md`).
- **Messages never hold the line** (account numbers, labels): name the line number, record code, field and position
  (see `architecture.md`).
- **Branches**: pull requests and releases target `6.x`; tags have no `v` prefix (see `branches-releases.md`).
