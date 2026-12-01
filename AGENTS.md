# Project rules

Laravel 13 + React starter kit (Inertia, TypeScript, Tailwind, shadcn/ui), SQLite, Pest. These rules apply to every change, human or AI.

## Conventions

- Follow Laravel 13 conventions: Form Requests for validation, policies for authorisation, enums in `app/Enums`, actions in `app/Actions` for multi-step writes.
- Migrations are additive. Never edit a migration that has already run; add a new one.
- `Model::preventLazyLoading()` is on outside production. Eager load what a page needs.

## Access control

- Every portal route sits behind `auth` + the portal middleware (`portal:management` or `portal:installer`). Exceptions: login, password reset, the intake API, and personal settings (`/settings/*`, behind `auth`, own record only).
- Every Form Request's `authorize()` calls the policy, so a 403 comes before validation.
- Lookups the user may not see are scoped and return 404 (e.g. `Lead::visibleTo($user)->findOrFail($id)`), not 403.
- Never take `role`, `portal`, `installer_id` or lead `status` from user input without an explicit rule. They are not mass-assignable; trusted code sets them.

## Tests and checks

- Every feature has a feature test, including the attacker's view (wrong portal, wrong business, staff, forged fields).
- The route sweep test covers all portal routes automatically; don't exclude new routes from it.
- Before each commit: `composer test` (Pint check, PHPStan, Pest) and `npm run check && npm run types:check`.

## Evidence

- Never report work as done without evidence the reviewer can see.
- PR titles use conventional commits in plain language, e.g. `feat(installer): installers only see their own leads`.
- PR descriptions are written for a non-specialist reviewer: plain English, one idea per bullet, apply the unslop skill; technical detail goes in a collapsible section.
- UI changes: before/after screenshots. Multi-step or motion changes: a short video. API changes: curl output with status codes. Always include the test summary.
- Show the attacker's view too (wrong portal, another business's record).
- When proving a test can fail, attach both outputs to the PR: red (the deliberate break and the failing run) and green (the revert and the passing run).
- Upload evidence to the PR with `gh pr create/edit --attach`. Never commit PR-only screenshots or assets.
- The brief is the source of truth. If something is unclear, ask, or record an assumption in `docs/decisions.md`; don't invent requirements.

## Process

- One branch and PR per slice, merged with a merge commit. PR body: goal, how, tests run, limits, evidence.
- Record design decisions in `docs/decisions.md`, AI mistakes in `docs/ai-mistakes.md`, time in `docs/time-log.md`, and keep `docs/access-matrix.md` current.
- Read every edited file back. A command that "succeeded" is not proof the edit is right.
