# Decisions

Each entry gives the decision, the options considered, the choice made and why.

## D1. Stack

- **Options:** the React starter kit (Inertia); the Livewire/Blade kit; a separate SPA with an API.
- **Choice:** Laravel 13 with the official React starter kit (Inertia, React, TypeScript, Tailwind, shadcn/ui, Fortify), SQLite, the `log` mail driver and Pest.
- **Why:** it's one app with server-side routing and controllers, so the access rules stay in Laravel, and the only public API is lead intake. SQLite makes it possible to run the app from the README alone. Password reset emails are written to `storage/logs/laravel.log`.

## D2. No self-registration, email verification or self-deletion

- **Options:** remove the features; keep the routes and just hide the links.
- **Choice:** remove Fortify `registration()` and `emailVerification()`, their pages and tests, and the starter kit's "Delete account" route, request and component.
- **Why:** admins create users in this domain. Hiding a link doesn't close the endpoint, and the starter kit's self-delete breaks the brief's rule that "a user must not be able to remove their own account". Tests prove the routes are gone.

## D3. User data model (choice 1a)

- **Options:** (a) one `users` table with `portal`, `role` and `installer_id`; (b) separate tables or guards for managers and installer users; (c) spatie/laravel-permission.
- **Choice:** (a). The columns are cast to enums and are not mass-assignable.
- **Why:** both kinds of user log in the same way, and Fortify expects a single provider. The cost is that "installer users need an installer, managers must not have one" is enforced in code, not in the database.

## D4. Lead statuses (choice 2a)

- **Options:** (a) a fixed lifecycle where installers only move forward; (b) installers pick any status; (c) a state-machine package.
- **Choice:** (a). `new → allocated → contacted → quoted → won | lost`, plus `rejected`. Managers own `new` and `allocated`. Installers move forward using one transition table.
- **Why:** it's easy to explain and to test, and installers can't set `new` or skip steps.
- **Mapping to the brief:** the brief's "in progress" is our `contacted` and `quoted` statuses.

## D5. What `rejected` means (choice 3a)

- **Options:** (a) the lead stays on the installer and shows as rejected; (b) rejecting unallocates the lead back to `new`.
- **Choice:** (a).
- **Why:** managers can see who declined the lead, then reallocate it.

## D6. Deleting an installer (choice 4a)

- **Options:** (a) soft delete; (b) block deletion while the installer has leads; (c) hard delete.
- **Choice:** (a). Open leads go back to `new` and unallocated, won and lost leads keep their installer link, and the installer's users can no longer log in.
- **Why:** it keeps the history of outcomes without leaving active leads with a business that no longer exists.

## D7. Repeat customers (choice 5a)

- **Options:** (a) match on email, reuse the customer and don't overwrite their details; (b) create a new customer for every lead.
- **Choice:** (a).
- **Why:** with overwriting, anyone who knows a customer's email could change their address through the intake endpoint. If a customer has moved, a manager edits their details by hand.

## D8. Staff managers and installer users (choice 6a)

- **Options:** (a) only admin managers manage installer users; (b) all managers do.
- **Choice:** (a).
- **Why:** the brief says both "managers can add users for any installer" and "staff managers cannot manage users". We follow the stricter rule.

## D9. Intake protection (choice 7a)

- **Options:** (a) an API key per lead source, stored hashed, plus a per-IP rate limit; (b) Sanctum tokens for an "intake" user; (c) a public form with a CAPTCHA.
- **Choice:** (a). The key is sent in the `X-Api-Key` header, and the lead's source comes from the key.
- **Why:** it's easy to call from curl or Postman, the key also records where the lead came from, and a leaked database doesn't leak working keys.

## D10. Extras (choice 8a)

- **Options:** (a) the allocation email only; (b) the allocation email, then postcode auto-allocation.
- **Choice:** (a).
- **Why:** there's one less build day than planned, and the brief prefers quality over quantity. The email is a small change in a single place (allocation), and installers get real value from it.

## D11. Wrong-portal and hidden-record responses (choice 9a)

- **Options:** (a) 403 for the wrong portal, 404 for records the user may not see; (b) 404 everywhere.
- **Choice:** (a).
- **Why:** everyone knows the portals exist, so a 403 there hides nothing and is clear. Hiding whether a lead or user exists does matter, so those return 404.

## D12. Schema details (applies D3, D6, D7)

```
installers 1──* users   (users.installer_id, null for managers)
installers 1──* leads   (leads.installer_id, null while unallocated)
customers  1──* leads   (leads.customer_id, required)
```

- **Enums** (`Portal`, `Role`, `LeadStatus`) are stored as strings: readable in SQL, and safe to reorder.
- **Not mass-assignable:** `users.portal`, `users.role`, `users.installer_id`, `leads.status`, `leads.installer_id`, `leads.customer_id`. Trusted code sets them explicitly.
- **Foreign keys restrict deletes.** Installers are soft-deleted (D6), so a hard delete of an installer, or of a customer who still has leads, is a bug, and the database refuses it instead of silently orphaning rows.
- `Lead::installer()` includes soft-deleted installers, so won and lost leads still show who handled them.
- **Defaults on the users columns** (`portal = installer`, `role = staff`) exist only so the additive migration works on a table that already has rows. They are the least-privilege values (an installer staff user with no business sees nothing). Code always sets both explicitly.
- `received_at` is separate from `created_at`, because a manager may enter yesterday's phone enquiry today.
- `source` is a short text label ("Website form", "Phone call"). Intake leads take it from the API key's source name (D9).
- **Indexes:** `leads.status`, and `(installer_id, status)` for the installer's own-leads list.
- Customer emails are stored in lower case, so repeat enquiries match (D7).

## D13. Two portals in one app (applies D11)

- **Routes:** `/manage/*` and `/installer/*` are two route groups (`routes/manage.php`, `routes/installer.php`). Each sits behind `auth` and the `portal:<name>` middleware (`EnsurePortal`). The wrong portal gets a 403.
- **Deleted businesses:** `EnsurePortal` also refuses an installer user whose business is soft-deleted or missing (D6).
- **Check order:** `EnsurePortal` runs straight after authentication and before route model binding. A user in the wrong portal then gets a 403 before any record is looked up, and never a 404 that reveals whether a record exists. The practice build needed this fix once user routes existed.
- **Login redirect:** Fortify still sends every login to `/dashboard`. `PortalHomeController` forwards each user to their own portal, so login, password reset and the logo link all share one rule.
    - **Alternative:** a custom Fortify `LoginResponse`. It only covers login, not the other entry points.
- **Navigation:** the server builds the sidebar links from the user's portal and role (`App\Support\Navigation`) and shares them with every page. Hiding a link is for usability only; the routes stay guarded on the server.
- **Shared pages:** personal settings (`/settings/*`: profile, password, appearance) stay outside both portals, behind `auth`. Every user needs them, and they only ever touch the logged-in user's own record.
- **Removed starter code:** the unused header layout and the footer links to the Laravel repository and docs. They don't belong in a client's app.

## D14. Installer management (applies D6, D8)

- **Who:** all managers, admin and staff. `InstallerPolicy` allows any manager, and the `portal:management` middleware already blocks everyone else. The policy is a second layer: it stays attached to the model if a route ever moves outside the group.
- **Check order:** `InstallerRequest::authorize()` asks the policy, so an installer user posting to the create or edit form gets a 403 before any validation message.
- **Postcodes:** stored in one format, upper case with one space (`so14  3jx` becomes `SO14 3JX`), then checked against a UK pattern. One format makes postcodes comparable later.
- **Emails:** installer emails are stored in lower case. They don't need to be unique, because two branches can share one inbox.
- **Deleting an installer** (`DeleteInstaller`, one transaction): open leads (allocated, contacted, quoted, rejected) go back to New and unallocated. Won and lost leads keep the link. The installer is soft-deleted. The manager sees how many leads came back: "4 open leads went back to New."
- **Users of a deleted installer:**
    - They can't log in: Fortify's `authenticateUsing` checks the business after a correct password and says "Your installer business no longer has access to this system." A wrong password gets the normal error, so the message never reveals which emails exist.
    - A user already logged in is refused by `EnsurePortal` (D13).
- **"Active leads"** in the list means allocated, contacted or quoted: the leads the installer is working on now.
- **Profile:** shows the installer's users read-only. Adding, editing and removing installer users comes with user management (S6).

## D15. Leads and customers in the management portal (applies D4, D5, D7)

- **Customers are edited through their leads.** The brief requires a customer record for every lead, but no separate customer screens. The lead form holds the customer's details. Editing them changes the customer for all of their leads, and the form says so when there is more than one. A lead page lists the customer's other leads.
    - **Decision (confirmed after review of PR #5):** no separate customer screens or customer deletion. Customers are edited through their leads. They are contact history, so they stay when a lead is deleted. A customers page with enquiry history is listed as a next step in the README.
- **New leads:** always New and unallocated. `status` and `installer_id` are not form fields on create, and forged values are ignored.
- **Repeat customers** (D7): `FindOrCreateCustomer` matches on lower-cased email and never overwrites. The manager sees: "Lead added for existing customer Jo Repeat. Their stored details were kept." The intake API will use the same action.
- **Allocation has its own endpoint** (`PUT` and `DELETE /manage/leads/{lead}/allocation`, `AllocateLead`). It is the only code that changes a lead's installer:
    - allocating or reallocating sets the status to Allocated, so a new installer starts from the beginning;
    - unallocating sets it back to New;
    - won and lost leads can't be moved;
    - only active installers can be chosen.
    - S8's allocation email will be sent from this one place.
- **Manager status edits** are limited so status and allocation can't disagree. An unallocated lead can only be New. An allocated lead can be any status except New, because Unallocate does that.
- **Filters** (status, installer, unallocated) are validated and kept in the address bar, so a filtered list can be bookmarked and pagination keeps the filter. Unknown values give an error instead of a silently empty list.
- **Queries:** the list eager loads only the customer and installer columns it shows. Pages are built without lazy loading, and a deleted installer still shows on its won or lost leads as "Name (deleted)".

## D16. The installer portal (applies D4, D5, D11)

- **Scoped lookups:** every installer lead query starts from `Lead::visibleTo($user)`. Managers see every lead. Installer users see only leads whose `installer_id` is their business. `findOrFail` on that query turns another business's lead, an unallocated lead and a missing lead into the same 404, so a guessed ID confirms nothing.
    - **Alternative:** route model binding plus a policy. It answers 403 for another business's lead, which confirms the lead exists.
    - An installer user without a business sees nothing. They never fall through to `installer_id is null`, which would match the unallocated leads.
- **Second layer:** `LeadPolicy::view` and `updateStatus` check the business again after the scoped lookup. The S5 red/green proof shows why both layers help: without the scope, the policy still blocked changes, but the list leaked other businesses' leads and single pages answered 403 instead of 404.
- **Status changes:** one endpoint, `PATCH /installer/leads/{id}/status`. It reads only `status`, which must be in `LeadStatus::installerTransitions()`. The installer can't reach `installer_id` or any other field.

| From                | Installer may set           |
| ------------------- | --------------------------- |
| Allocated           | Contacted, Rejected         |
| Contacted           | Quoted, Won, Lost, Rejected |
| Quoted              | Won, Lost                   |
| Won, Lost, Rejected | nothing                     |

- Rejecting keeps the lead on the installer (D5). A manager sees it as Rejected and can reallocate it.
- Admin and staff installer users can both update status. The brief gives that to "installer users" without a role split.
- **No create, delete or reallocate routes** exist in the installer portal, so those actions are missing rather than hidden. The manager routes refuse installer users with 403 (route sweep).
- **UI:** the lead page shows only the next allowed statuses as buttons ("Mark as contacted", "Reject lead"). The server checks again anyway. The customer's email and phone are clickable links.

## D17. User management (applies D3, D8)

- **Who manages whom:**
    - Admin managers manage managers (`/manage/users`) and any installer's users (from the installer profile, `/manage/installers/{id}/users`).
    - Installer admins manage their own business's team (`/installer/users`).
    - Staff in either portal manage nobody, and that includes staff managers and installer users (D8).
- **Admin check before any lookup:** user pages sit behind `portal:management,admin` or `portal:installer,admin`. `EnsurePortal` now takes an optional role and runs before route binding, so staff get 403 on every user page, whatever ID they type. The S6 red/green proof shows that without it, the pages with an ID answered 404 to staff, because the lookup ran first.
- **Other teams' accounts are 404**, through route binding:
    - `{manager}` only finds management users;
    - `{member}` only finds users of the logged-in installer admin's own business;
    - `{installer}/users/{user}` is a scoped binding, so the user must belong to that installer.
- **The server sets the sensitive fields:** `SaveUser` takes `portal` and `installer_id` from the page the admin is on, never from the form. The role comes from the form, because the brief lets admins set it.
- **Self-protection:**
    - You can't remove your own account. `UserPolicy::delete` returns 403: "You can't remove your own account."
    - You can't change your own role. A rule in `UserRequest` returns "You can't change your own role." An admin's only possible change is a downgrade, so "no change" covers it.
    - The UI hides Remove and locks the role on your own row, but the server enforces both.
    - The profile settings form only accepts name and email, so it can't change role, portal or business either.
- **Passwords:** the admin sets the first password, and it is hashed. The user can change it in settings, or use "Forgot password".
    - **With more time:** create the account without a password and email a "set your password" link, so admins never know anyone's password.
- **Three plain controllers** (`ManagerController`, `InstallerUserController`, `Installer\TeamController`) share one Form Request, one `SaveUser` action, one small trait for page data, and two React pages. The practice build used an abstract base controller. Three plain ones are easier to follow, and the duplication is a few lines each.

## D18. The lead intake API (applies D7, D9)

- **Endpoint:** `POST /api/leads`, with the JSON body `{ customer: { name, email, phone, address, postcode }, product, notes? }`. The full reference is `docs/api/lead-intake.md`, with a Postman collection next to it.
- **Answers:**
    - 201 with `{ data: { id, status, received_at } }`. It doesn't echo customer details back.
    - 422 with a message per field. It answers in JSON even when the caller forgets the `Accept` header.
    - 401 for a missing or wrong key.
    - 429 above 30 requests a minute per IP.
- **Protection (D9):**
    - Each website or form is a `lead_sources` row with its own key (`lk_` plus 40 random characters), created with `php artisan intake:create-source <name>`. The key is printed once. Only its SHA-256 hash is stored, and `last_used_at` records when the key was last used.
    - SHA-256 rather than bcrypt: the key is long and random, so it can't be guessed, and a fast hash lets the app look it up directly.
    - The rate limit runs before the key check, so guessing keys is limited too.
    - The route sweep's "public list" test forced the endpoint to be listed explicitly as public: it is protected by the key, not a login.
- **Trust boundary:** the server sets the status (New), the installer (none), the source (from the key's name) and the received date (server time). Fields with those names in the body are ignored.
- **One transaction:** the customer (found or created, never overwritten, D7) and the lead are saved together, so a failure can't leave a customer without their lead.
- **Second layer:** the controller refuses a request with no authenticated source, in case the route ever loses its key check. The S7 red/green proof shows this layer kept the answer at 401 and saved nothing.
- **Demo key:** the seed data creates `demo-website` with the key `demo-intake-key-local-only`, so the README and Postman examples work straight away. It is for local use only, like the seeded passwords.
- **For production:** HTTPS only, a screen to rotate and revoke keys, limits per key, and a CAPTCHA if a public browser form posts directly.

## D19. Allocation email (extra E-1, choice 8a)

- **Why this extra:** installers learn about new work without having to check the portal. It is a small change in one place (`AllocateLead`), so it fits the time left better than auto-allocation.
- **When:** a lead is allocated or reallocated to an installer. The new installer is emailed. The old one isn't, and nothing is sent on unallocation or when a won or lost lead is refused.
- **To whom (confirmed after review of PR #9):** the installer business's email (`installers.email`), not every installer user. One inbox per business matches the profile data the brief asks for. Letting each business choose who receives these emails is listed as a next step in the README.
    - **Alternative:** email each installer admin. That suits businesses where people want their own copy.
- **Content:** the product, the customer's name and postcode, and a "View the lead" link into the installer portal. Contact details stay behind the login, which keeps personal data out of inboxes.
- **Queued (`ShouldQueue`) and `afterCommit()`:** the manager doesn't wait on the mail server, a failed send can be retried, and no email goes out if the save rolls back. The cost is that a queue worker must run. `composer run dev` already starts one (`queue:listen`), and `QUEUE_CONNECTION=database` keeps jobs in SQLite.
- **Links in queued email use `APP_URL`,** because a queued job has no web request to take the host from. `.env.example` sets it to `http://localhost:8001`.
- **Same installer is refused:** allocating a lead to the installer it already has now answers "This lead is already allocated to Bright Windows Ltd." Before, it would have reset the lead to Allocated and sent a duplicate email.
- **Mail locally:** `MAIL_MAILER=log`, so emails appear in `storage/logs/laravel.log`.
