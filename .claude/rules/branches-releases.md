---
paths:
    - 'CHANGELOG.md'
    - 'CONTRIBUTING.md'
    - '.github/workflows/docs.yml'
    - 'docs/astro.config.mjs'
    - 'docs/src/content/docs/upgrading/**'
---

# Branches and Releases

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

## Releases

Follow the `silarhi-package-release` skill. Tags have **no `v` prefix**: `X.Y.Z` (recent ones are
lightweight, a few old ones such as `5.0.0` annotated), and GitHub release titles are `X.Y.Z` too. Date the CHANGELOG
section and set its link line (`[X.Y.Z]: https://github.com/silarhi/cfonb-parser/compare/A.B.C...X.Y.Z`) in a
`chore(release): X.Y.Z` commit on `6.x`, wait for CI, then create the tag with `gh release create X.Y.Z --target
<full SHA of origin/6.x> --title X.Y.Z --notes-file <the CHANGELOG section body> --latest` (only admins can create
tags: `release tags` ruleset). Packagist updates from the GitHub hook; the docs deploy picks the new version up from
the CHANGELOG.
