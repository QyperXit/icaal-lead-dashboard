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

## M6. A test that checked the wrong middleware name (S2)

- **What:** the route sweep built the expected middleware from the route name prefix, so `manage.*` routes expected `portal:manage`. The real middleware is `portal:management`, so the test failed on a correct app.
- **Caught by:** reading the failure before touching the app. The app was right and the test was wrong.
- **Fix:** an explicit map from prefix to middleware in the test.

## M7. "Before" screenshots that showed the new code (S2)

- **What:** to capture "before" screenshots, the AI ran the `main` branch from a git worktree with a symlinked `vendor` folder. Composer's autoloader resolves the symlink, so the "before" server ran the new branch's code. The first "before" capture was an error page caused by the new code. A quieter mismatch could have produced false before/after evidence.
- **Caught by:** looking at the screenshot. The error page named the real project path, not the worktree.
- **Fix:** gave the worktree its own copy of `vendor` and regenerated its autoloader, then retook the screenshot. Also, a `git diff` meant to show the one-line break for the red run showed the whole uncommitted slice, so the red/green proof now diffs against a saved copy of the file.

## M8. A route sweep that could not catch what it claimed to (S2, caught in S3)

- **What:** the sweep filled every route ID with `1`. The installer user the test logs in as belongs to installer 1, so that record always existed. If the record lookup ran before the portal check, the lookup still succeeded and the portal check still gave 403. So the sweep could not prove the order of the checks, even though D13 said it would.
- **Caught by:** the red/green rule. Removing the ordering line should have turned the sweep red, but it stayed green.
- **Fix:** the sweep now uses an ID that doesn't exist (`999999`). Without the ordering it now fails with four 404s, and with it passes. The weak run, the red run and the green run are all on the S3 PR.

## M9. Sample addresses with hidden line breaks (S1, caught in S4)

- **What:** the factories used Faker's `streetAddress()`. In the en_GB locale it sometimes returns two lines ("Studio 85" and "Cox Ridge" on separate lines). Five seeded customers had a line break in their address. The lead page showed "Studio 85 Cox Ridge", but the edit form's text input dropped the break and showed "Studio 85Cox Ridge".
- **Caught by:** reading the S4 screenshots side by side.
- **Fix:** the factories join the lines with a comma, and a test checks that generated addresses are single-line. After reseeding, no customer address contains a line break.

## M10. Read the lead ID from the wrong place (S5)

- **What:** the first version of `LeadStatusRequest` looked the lead up with `$this->integer('lead')`. That reads the request body, not the `{lead}` in the URL. Every status change would have looked up ID 0 and answered 404, even for the user's own leads. It was a safe failure, but a broken feature.
- **Caught by:** reading the file back before running anything, as `AGENTS.md` asks.
- **Fix:** read `$this->route('lead')`. The test "moves a lead forward through the installer statuses" proves the user's own leads can be updated.

## M11. Every "Add user" page crashed, and the tests didn't open it (S6)

- **What:** the shared user form built its page data with `$user?->only([...]) + ['role' => $user->role->value]`. For a new user `$user` is null, so all three "Add user" pages threw an error. PHPStan didn't flag it. The tests only sent the form; none opened the page.
- **Caught by:** the browser check. The add page showed Laravel's error screen.
- **Fix:** build the array only when there is a user. A new test opens every add and edit user page in both portals; it failed on the bug and passes on the fix (both outputs on the PR). The same kind of test now covers the add and edit installer and lead pages, which had only been checked by hand.
