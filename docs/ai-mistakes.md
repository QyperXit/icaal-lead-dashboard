# AI mistakes log

Where the AI (or generated scaffold code) got it wrong, how it was caught, and the fix. Written as it happens.

## M1. A failing check reported as success (S0)

- **What:** the AI ran Pint, PHPStan and Pest in one chained shell command. PHPStan crashed (128 MB memory limit), but the command as a whole exited 0, because the last command in the chain succeeded.
- **Caught by:** reading the output instead of the exit code.
- **Fix:** `types:check` now runs `phpstan analyse --memory-limit=1G`. Checks are re-run with `set -o pipefail`, and each exit code is printed separately.

## M2. Scaffold ignored `AGENTS.md` (S0, scaffold)

- **What:** the starter kit's `.gitignore` lists `/AGENTS.md`, so the project rules file would never have been committed.
- **Caught by:** reading `.gitignore` before the first commit.
- **Fix:** removed that line, and added `/.atomic` (a local tool folder) instead.

## M3. Scaffold allowed self-registration and self-deletion (S0, scaffold)

- **What:** the starter kit ships `/register` and a "Delete account" button. Both break the brief: admins create users, and users must not be able to remove their own account.
- **Caught by:** reading the routes and Fortify features against the brief. This was a known lesson from the practice build.
- **Fix:** removed both (D2), and tests prove the routes return 404 or 405.

## M4. Reset the database the running dev server uses (S1)

- **What:** the AI ran `php artisan migrate:fresh --seed` to check the seeders, on the same SQLite file the 8001 dev server was serving. That wiped the temporary `demo@example.com` user from S0's browser check. The same mistake happened in the practice build.
- **Caught by:** checking the users table output, which listed only seeded accounts.
- **Fix:** no harm this time (PR #1 was already merged, and the seeded logins replace the demo user). From now on, check for a running server before resetting data, and say so in the slice summary.

## M5. Claimed a "the test can fail" check without evidence (S1)

- **What:** the AI broke `User`'s `#[Fillable]` on purpose and saw the test fail, but the PR only said so in a sentence. That breaks our own evidence rule.
- **Caught by:** the reviewer (me), reading PR #2.
- **Fix:** redid the check, capturing the red and green runs (the diff, the failing assertion, the revert and the pass), and attached both to PR #2. `AGENTS.md` now requires red and green output on the PR for every check like this.
