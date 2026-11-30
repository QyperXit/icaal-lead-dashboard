# Project rules

Laravel 13 + React starter kit (Inertia, TypeScript, Tailwind, shadcn/ui), SQLite, Pest. These rules apply to every change, human or AI.

## Conventions

- Follow Laravel 13 conventions: Form Requests for validation, policies for authorisation, enums in `app/Enums`, actions in `app/Actions` for multi-step writes.
- Migrations are additive. Never edit a migration that has already run; add a new one.
- `Model::preventLazyLoading()` is on outside production. Eager load what a page needs.

## Access control

- Every route except login, password reset and the intake API sits behind `auth` + the portal middleware (`portal:management` or `portal:installer`).
- Every Form Request's `authorize()` calls the policy, so a 403 comes before validation.
- Lookups the user may not see are scoped and return 404 (e.g. `Lead::visibleTo($user)->findOrFail($id)`), not 403.
- Never take `role`, `portal`, `installer_id` or lead `status` from user input without an explicit rule. They are not mass-assignable; trusted code sets them.

## Tests and checks

- Every feature has a feature test, including the attacker's view (wrong portal, wrong business, staff, forged fields).
- The route sweep test covers all portal routes automatically; don't exclude new routes from it.
- Before each commit: `composer test` (Pint check, PHPStan, Pest) and `npm run check && npm run types:check`.

## Process

- One branch and PR per slice, merged with a merge commit. PR body: goal, how, tests run, limits, evidence.
- Record design decisions in `docs/decisions.md`, AI mistakes in `docs/ai-mistakes.md`, time in `docs/time-log.md`, and keep `docs/access-matrix.md` current.
- Read every edited file back. A command that "succeeded" is not proof the edit is right.
