---
paths:
    - 'src/**'
    - 'tests/**'
    - 'docs/examples/*.php'
    - 'docs/scripts/**'
    - '.php-cs-fixer.dist.php'
    - 'phpstan.neon'
    - 'psalm.xml'
    - 'psalm_baseline.xml'
    - 'rector.php'
    - 'composer.json'
---

# Coding Conventions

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

## Dependency Constraints

- **No runtime dependency** besides `ext-ctype`: never add a `require`. An optional integration belongs in another
  package.
- **QA tools** only in `require-dev`; `config.bump-after-update: dev` bumps them after `composer update` (they are the
  only dev dependencies), and Renovate bumps `require-dev` ranges. PHPUnit and Psalm allow several majors, so that
  Composer finds one for each PHP of the matrix, PHP 8.2 included.
