---
paths:
    - 'docs/src/**'
    - 'docs/examples/**'
    - 'docs/scripts/**'
    - 'docs/astro.config.mjs'
    - 'README.md'
    - 'CHANGELOG.md'
---

# Documentation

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
   (Architecture Notes and Domain Exceptions now live in `.claude/rules/architecture.md` and `exceptions.md`.)
5. **`CHANGELOG.md`**: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Every user-facing change gets an entry
   under the next version, `## [X.Y.Z] - Unreleased` (next minor, next patch for fixes only, next major for a BC break),
   never `[Unreleased]`. Prefix breaking changes with **BC break:** and say what users must change. Skip dependency
   bumps, CI and tooling changes.
