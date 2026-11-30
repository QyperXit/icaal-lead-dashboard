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
