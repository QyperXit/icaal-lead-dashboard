# ICAAL Lead Management Dashboard

A Laravel app for a manufacturer that sends consumer enquiries (leads) to its network of installer businesses. Managers receive leads, allocate them to installers and follow them through. Installers log in to their own portal, see only their own business's leads and update them as the work progresses. Websites send new leads in through a protected API.

Built with Laravel 13 and the official React starter kit (Inertia, React, TypeScript, Tailwind, shadcn/ui), SQLite and Pest.

## Setup and run

You need PHP 8.3 or newer (with the SQLite extension), Composer 2 and Node.js 22.

```bash
git clone https://github.com/QyperXit/icaal-lead-dashboard.git
cd icaal-lead-dashboard
composer setup
composer run dev
```

Then open http://localhost:8001.

- `composer setup` installs the PHP and JavaScript packages, creates `.env` from `.env.example`, generates the app key, creates the SQLite database with the sample data, and builds the front end. Run it once, on a fresh clone.
- `composer run dev` starts the web server on port 8001, the queue worker that sends emails, the log viewer and Vite.
- Port 8001 is used because 8000 is often taken. If you change it, change both `SERVER_PORT` and `APP_URL` in `.env`, because links in queued emails are built from `APP_URL`.
- To reset the sample data at any time: `php artisan migrate:fresh --seed`.
- Emails aren't sent anywhere. They are written to `storage/logs/laravel.log`.

## Logins

Every sample account has the password `password`.

| Portal     | Role  | Email                      | Business            |
| ---------- | ----- | -------------------------- | ------------------- |
| Management | Admin | manager.admin@example.com  |                     |
| Management | Staff | manager.staff@example.com  |                     |
| Installer  | Admin | bright.admin@example.com   | Bright Windows Ltd  |
| Installer  | Staff | bright.staff@example.com   | Bright Windows Ltd  |
| Installer  | Admin | northern.admin@example.com | Northern Roofing Co |
| Installer  | Staff | northern.staff@example.com | Northern Roofing Co |

The sample data also has leads in every status for both businesses, some unallocated leads, and a repeat customer (jo.repeat@example.com) with two leads.

What each login can do:

- **Admin managers** manage installers, leads, allocation, manager accounts and every installer's users.
- **Staff managers** do the same, except managing users.
- **Installer admins** see and progress their business's leads and manage their business's team.
- **Installer staff** see and progress their business's leads.

## Submit a test lead

With the app running, send this request. It uses the demo API key from the sample data:

```bash
curl -i -X POST http://localhost:8001/api/leads \
  -H "X-Api-Key: demo-intake-key-local-only" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "customer": {
      "name": "Jo Bloggs",
      "email": "jo.bloggs@example.com",
      "phone": "07700 900123",
      "address": "5 Elm Road, Bath",
      "postcode": "BA1 1AA"
    },
    "product": "Windows",
    "notes": "Six windows, would like a quote."
  }'
```

The answer is `201 Created` with the new lead's ID. Log in as a manager and open Leads: the lead is at the top, New and unallocated, with the source "demo-website".

- **Postman:** import `docs/api/lead-intake.postman_collection.json`. It has a valid request, an invalid one (422) and one without a key (401).
- **Full reference:** `docs/api/lead-intake.md` covers every field and answer.
- **Your own key:** `php artisan intake:create-source my-website` prints a new key once.

To see the allocation email, allocate a lead to an installer as a manager, then look at the end of `storage/logs/laravel.log`.

## Tests

Run `composer test`. It runs the code style check (Pint), static analysis (PHPStan) and about 200 Pest tests. `npm run check` and `npm run types:check` check the front end.

- **Features:** every requirement in the brief has tests, from login and allocation to the intake API and the email.
- **The attacker's side:** tests try the wrong portal, another business's records, staff instead of admin, and requests with no key or a wrong key.
- **Forged fields:** tests send values such as `role=admin`, `status=won` or another `installer_id`, and check that they're ignored.
- **The route sweep:** one test finds every page by itself and tries it as the wrong user and as a logged-out visitor, so new pages are covered automatically.
- **Pages open:** every list, add and edit page is opened, not just submitted.

For key rules, the PRs show red/green proof: the rule removed on purpose, the test failing, then the rule restored and the test passing.

Every access rule in the brief, with the code that enforces it and the test that proves it, is listed in [docs/access-matrix.md](docs/access-matrix.md).

## Key decisions and assumptions

The full list, with the options considered for each, is in [docs/decisions.md](docs/decisions.md). The main ones:

- **One app, two portals.** Managers use `/manage` and installers use `/installer`. Each user belongs to one portal. Opening the other portal gives 403. The check runs before any record is looked up (D13).
- **Installers only reach their own leads.** Every installer lookup is limited to their business. Another business's lead, an unallocated lead and a lead that doesn't exist all answer 404, so guessing IDs reveals nothing (D16).
- **The server sets the sensitive fields.** Role, portal, business, lead status and installer are never taken from a form without a rule. Tests send forged values to check this (D12, D15, D17, D18).
- **Lead statuses:** New, Allocated, Contacted, Quoted, then Won or Lost, plus Rejected. The brief's "in progress" is Contacted and Quoted. Managers own New and Allocated through allocation. Installers can only move a lead forward (D4, D16).
- **Rejected leads stay with the installer,** so managers can see who declined them and reallocate them (D5).
- **Deleting an installer is a soft delete.** Its open leads go back to New and unallocated, won and lost leads keep its name, and its users can no longer log in (D6, D14).
- **Repeat customers are matched by email and never overwritten,** so nobody can change a customer's address by sending a new enquiry. Customers are edited through their leads; there are no separate customer screens (D7, D15).
- **Staff managers can't manage installer users either.** The brief says both "managers can add users for any installer" and "staff managers cannot manage users"; I followed the stricter rule (D8).
- **Nobody can remove their own account or change their own role.** This is enforced on the server in both portals (D17).
- **The intake API needs a key per website or form.** Only a hash of each key is stored, the key decides the lead's source, and each IP can send 30 requests a minute (D9, D18).
- **Extra chosen: the allocation email.** It goes to the installer business's inbox, is sent in the background, and contains no customer contact details (D10, D19). Auto-allocation by postcode was left out to keep the time for testing and evidence.
- **No self-registration or email verification.** Admins create every account. The starter kit's "Delete account" button was removed, because the brief forbids self-removal (D2).

## What I'd do next

- A customers page with enquiry history: one place to see a customer and all their leads, instead of reaching them through a lead.
- Let each business choose who receives allocation emails, instead of always the business inbox.
- Invite new users by email with a "set your password" link, so admins never choose anyone's password.
- A screen to create, rotate and revoke intake API keys, and limits per key as well as per IP.
- An activity history on each lead: who allocated it, and when each status changed.
- Auto-allocation by postcode area, with a clear rule for no match and several matches.
- Reporting for managers: leads by status, installer and date range, with export.
- Restoring a deleted installer from the app. The data is kept, so this is mostly a screen.

## Unfinished

All the core requirements in the brief are done. Left out or not yet handled:

- Auto-allocation and reporting (optional extras, see above).
- A "last admin" guard. An admin can still remove every other admin. The self-protection rules mean at least one admin always remains.
- Production hardening for the intake API: HTTPS only, plus a CAPTCHA if a public browser form ever posts directly.
- Duplicate submissions: if a website sends the same enquiry twice (for example a double-clicked Submit), two leads are created. Next step: treat the same customer and product within a few minutes as one enquiry, or accept a unique submission ID from the website so repeats are ignored.

## Time spent

About 2 hours 44 minutes of active work over two sessions, counting building, my reviews, browser checks and evidence fixes. Breaks aren't counted, including an estimated 45-minute meal break in session 2. Before this, I built a throwaway practice version to learn Laravel, which I hadn't used before. That time isn't counted here. Session by session, with the time per slice, is in [docs/time-log.md](docs/time-log.md).

## How I worked

I directed and made the decisions. An AI coding agent wrote most of the code under my review. These files show how the work was done:

- [AGENTS.md](AGENTS.md): the rules every change had to follow, for me and the AI.
- [docs/plan.md](docs/plan.md): the brief turned into numbered acceptance criteria and slices, written before any code.
- [docs/access-matrix.md](docs/access-matrix.md): every access rule in the brief, where it's enforced and the test that proves it.
- [docs/decisions.md](docs/decisions.md): each decision with the options and why.
- [docs/ai-mistakes.md](docs/ai-mistakes.md): where the AI got it wrong and how each mistake was caught.
- [docs/time-log.md](docs/time-log.md): time spent.

Each slice was one pull request, merged with a merge commit, so the history shows the order of work. Each PR has a plain-English description and its evidence attached.

## How I used AI, and how I checked its work

I used an AI coding agent to write code, tests and docs. I treated everything it produced as a draft to be proven:

- **Plan and decisions first.** Before any code, the AI drafted the plan and listed the real decisions with options. I chose each one, and the choices are recorded in `docs/decisions.md`.
- **Tests for every feature, written from the attacker's side as well.** There are about 200 tests: wrong portal, another business's records, staff instead of admin, and forged fields. A **route sweep** test finds every portal page by itself and checks that the wrong portal, logged-out visitors and staff are refused. Pages added later are covered without editing it.
- **Proof that the tests can fail.** For key rules, the AI broke the code on purpose, showed the test failing, put it back and showed it passing. Both outputs are attached to the PRs. This caught a route sweep that could never have failed (AI mistake M8).
- **Evidence on every PR.** Before and after screenshots, videos of multi-step flows, curl output for the API, the attacker's view, and the full test output.
- **My own check before every merge.** I read each PR's evidence, then clicked through the steps in the browser myself before saying "merge". The data-model slice had no screens, so for that one I checked the logins and the sample data instead.
- **A log of the AI's mistakes.** `docs/ai-mistakes.md` records 11 of them, from a crashing "Add user" page to before-screenshots that secretly ran the new code. Each entry says how it was caught and fixed. Most were caught by tests, static analysis or reading the result, not by trusting that "the command succeeded".
- **A fresh clone check.** Before submitting, the repo was cloned into an empty folder and set up by following this README word for word. The proof is attached to the final PR.
