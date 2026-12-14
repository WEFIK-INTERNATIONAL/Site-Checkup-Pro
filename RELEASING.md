# Release Management Guide: Site Checkup

This document outlines the end-to-end release pipeline, verification gates, failure modes, and rollback procedures for **Site Checkup** (`genioussonu-site-checkup`) between GitHub and the official WordPress.org SVN repository.

---

## 1. Architecture & Release Principles

1. **Dual Distribution Model**:
   - **WordPress.org Release** (`genioussonu-site-checkup.zip`): Strictly adheres to Guideline 8 by stripping internal update checkers (`class-update-checker.php`), dev markdown files, and Tier 2 Nginx scripts. Built into `build/wporg/genioussonu-site-checkup/` and published to WordPress.org SVN `trunk` and `tags/x.y.z`.
   - **Self-Hosted Release** (`genioussonu-site-checkup-selfhosted.zip`): Includes the in-dashboard update checker and `update-info.json` for sites downloading directly from GitHub releases or `genioussonu.me`.

2. **Four-Point Version Synchronization**:
   Every release must synchronize the identical semantic version string (`x.y.z`) across:
   - Plugin header `Version:` in `genioussonu-site-checkup.php`.
   - `GENISICH_VERSION` constant in `genioussonu-site-checkup.php`.
   - `Stable tag:` in `readme.txt`.
   - `version` field in `update-info.json`.
   - Git tag `vx.y.z`.

3. **Strict Credential Isolation**:
   - SVN credentials (`SVN_USERNAME` and `SVN_PASSWORD`) reside exclusively in GitHub Repository Secrets within the protected `wordpress-org` environment.
   - Credentials are never logged, printed, or written to disk.

---

## 2. Release Workflow

### Step 1: Pre-Release Validation & Release Tooling

Ensure all work is committed and tests pass. Then run the automated release tool:

```bash
# Bump patch (e.g. 1.3.3 -> 1.3.4)
bin/release patch

# Or bump minor (e.g. 1.3.3 -> 1.4.0)
bin/release minor

# Or specify exact version
bin/release 1.4.0
```

`bin/release` executes the following automatic sequence:

1. **Dirty tree check**: Aborts if uncommitted changes exist.
2. **Version progression guard**: Ensures the new version is strictly greater than the latest git tag.
3. **Four-point version bump**: Synchronizes `genioussonu-site-checkup.php`, `readme.txt`, and `update-info.json`.
4. **Changelog verification**: Appends a changelog entry template in `readme.txt` if not present.
5. **Quality gate (`bin/precheck`)**: Executes all 8 compliance gates (version sync, syntax, unit tests, forbidden patterns, salt security, zip packaging, PHPCS, Plugin Check).
6. **Dual build**: Generates both distribution packages.
7. **Local commit & tag**: Commits as `"Release x.y.z"` and creates git tag `vx.y.z`.
8. **Push command display**: Outputs the push command without executing it.

### Step 2: Push Tag to GitHub

Inspect the commit and tag locally. When satisfied:

```bash
git push origin HEAD && git push origin vx.y.z
```

### Step 3: Automated CI/CD Release Pipeline (`release.yml`)

The GitHub Actions workflow triggers automatically on `v*` tags (or manual dispatch with dry-run support):

1. **`verify` job**:
   - Validates version consistency with `bin/check-version-consistency.php`.
   - Runs `bin/precheck`.
   - Executes WordPress official `plugin-check` CLI.
2. **`build` job**:
   - Generates the clean WordPress.org package (`build/wporg/genioussonu-site-checkup/`) and self-hosted package.
3. **`e2e` job**:
   - Boots a clean `wp-env` instance with `WP_DEBUG: true`.
   - Installs and activates the built zip.
   - Executes Playwright golden path tests with `@wordpress/e2e-test-utils-playwright`.
4. **`deploy-wporg` job**:
   - Gated by GitHub environment `wordpress-org`.
   - Uses `10up/action-wordpress-plugin-deploy` to atomically commit `trunk`, `tags/x.y.z`, and `.wordpress-org/` assets.
   - Supports `dry_run: true` input during manual dispatch.
5. **`github-release` job**:
   - Publishes GitHub Release `vx.y.z`.
   - Extracts release notes directly from `readme.txt` changelog entry.
   - Attaches both zip packages and `update-info.json`.
6. **`verify-live` job**:
   - Polls `https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=genioussonu-site-checkup`.
   - Verifies HTTP 200 on public plugin page and asset URLs.
   - Downloads public release zip and performs a smoke install test on `wp-env`.

---

### Running every gate locally

`bin/precheck` runs the PHPCS and Plugin Check gates only when the tools are available, and reports them as SKIP otherwise (never as passed):

```bash
# PHPCS with WordPress Coding Standards (e.g. installed with composer global require wp-coding-standards/wpcs)
PHPCS_BIN=/path/to/phpcs \
# WP-CLI for a test site that has the plugin-check plugin active and this build installed
PLUGIN_CHECK_WP="docker exec -u www-data my-test-site wp" \
bin/precheck
```

### WordPress.org SVN credentials

The deploy job reads the `SVN_USERNAME` and `SVN_PASSWORD` repository secrets. WordPress.org uses a dedicated **SVN password** (generate it on your WordPress.org profile under *Account & Security*); your account password will not work. If the deploy step fails with `E215004: Authentication failed`, update `SVN_PASSWORD` and re-run only the failed "Deploy to WordPress.org SVN" job. The GitHub release is published independently, after E2E, so it is not blocked by SVN problems.

The deploy uses `10up/action-wordpress-plugin-deploy` 2.3.0 with `BUILD_DIR`, so only the stripped `build/wporg/` package (no self-hosted update checker, no `update-info.json`) reaches WordPress.org. A guard step fails the job if those files ever appear in the build.

## 3. Asset Updates (`wporg-assets.yml`)

To update plugin assets (banners, icons, screenshots) without bumping code versions:

1. Run `bin/make-assets` to generate new PNG files into `.wordpress-org/`.
2. Commit changes and push to GitHub.
3. Trigger `.github/workflows/wporg-assets.yml` via GitHub Actions `workflow_dispatch`.

> **Caution (Guideline 14)**: Do not commit frequent asset or readme-only updates to SVN. Frequent commits solely to game the "last updated" date violate WordPress.org guidelines.

---

## 4. Failure Modes & Diagnostics

| Failure Mode | Root Cause | Resolution |
| --- | --- | --- |
| **`bin/release` aborts on dirty tree** | Uncommitted modifications or untracked files present. | Run `git status`, commit or stash changes (`git stash`), then retry. |
| **`bin/release` aborts on version check** | Requested version is $\le$ latest tag. | Choose a higher semantic version following SemVer rules. |
| **Precheck gate failure (`bin/precheck`)** | Syntax error, unit test failure, consent leak, or forbidden pattern. | Read the gate failure output. Fix the root cause and document in `docs/review-ledger.md` if review-related. |
| **E2E wp-env failure** | Plugin throws PHP notices/warnings under `WP_DEBUG: true`. | Check wp-env debug logs (`npx wp-env run cli tail -n 50 wp-content/debug.log`). Fix PHP warnings before deploying. |
| **SVN authentication error in CI** | `SVN_USERNAME` or `SVN_PASSWORD` invalid or secret not granted to environment. | Check GitHub repository settings &rarr; Environments &rarr; `wordpress-org` &rarr; Secrets. Re-enter credentials. |
| **SVN lock error** | Previous SVN transaction was aborted or interrupted. | 10up action cleans working directory on fresh checkout. If persistent, manual `svn cleanup` may be required on the staging repo. |

---

## 5. Rollback Procedures

### Scenario A: Local Tag Created but Not Pushed

If you ran `bin/release` but have not pushed yet:

```bash
# Delete local tag
git tag -d vx.y.z

# Reset commit
git reset --hard HEAD~1
```

### Scenario B: Tag Pushed, Deployment In Progress or Erroneous

If a bad version was deployed to WordPress.org, **do not attempt to delete the tag from SVN** (WordPress.org does not allow reusing tag names or deleting tags).

Instead, execute one of the two rollback methods:

#### Method 1: Immediate Emergency Readme Rollback (`rollback.yml`)

1. Go to **Actions** &rarr; **Rollback WordPress.org Stable Tag**.
2. Run workflow with input:
   - `previous_version`: The known stable version tag (e.g. `1.3.2`).
3. This workflow commits a single change to SVN `trunk/readme.txt`, reverting `Stable tag:` back to the older version. WordPress core updater will immediately stop offering the broken version.

#### Method 2: Hotfix Patch Release

1. Fix the bug on a branch.
2. Run `bin/release patch` to produce `x.y.(z+1)`.
3. Push the new tag to immediately trigger the automated release pipeline.
