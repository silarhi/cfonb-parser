---
paths:
    - '.github/**'
    - '.laminas-ci.json'
    - 'renovate.json'
    - 'phpstan.neon'
    - 'psalm.xml'
    - 'composer.json'
---

# CI/CD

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
