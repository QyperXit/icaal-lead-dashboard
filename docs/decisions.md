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
