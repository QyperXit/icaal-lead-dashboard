# Plan: Lead Management Dashboard

Source: ICAAL "Full Stack Developer Sample Project: Lead Management Dashboard". Every requirement in the brief is listed below as a numbered acceptance criterion (AC-n). Tests, PRs and `docs/access-matrix.md` refer to these numbers.

## Acceptance criteria

### Auth

- AC-1 Users log in with email and password, and can log out.
- AC-2 Users can reset a forgotten password by email (log mailer).
- AC-3 After login, each user lands in their own portal (management or installer).
- AC-4 There is no self-registration and no self-service account deletion.

### Portals and roles

- AC-5 Each user belongs to exactly one portal. The server refuses any route of the other portal.
- AC-6 Each portal has a home page that links only to the sections the user may access.
- AC-7 There are four roles (management admin and staff, installer admin and staff), with the permissions in the brief's table.

### Installers (management)

- AC-8 Managers create, view, edit and delete installers. Fields: business name, contact name, email, phone, address, postcode.
- AC-9 An installer has one or more users. Managers add, edit and remove them and set each one's role.
- AC-10 The installer profile shows its users and its allocated leads.

### Leads (management)

- AC-11 Every lead links to a customer. Fields: name, email, phone, address, postcode.
- AC-12 A lead has a customer, the product or service, notes, source, date received, status and an installer (optional).
- AC-13 Statuses cover the lifecycle from new, through allocated and in progress, to won, lost or rejected. A lead has exactly one status at a time.
- AC-14 Managers create, view, edit and delete leads.
- AC-15 Managers allocate, reallocate and unallocate a lead.
- AC-16 Managers list leads filtered by status and by installer, including unallocated.

### Installer portal

- AC-17 Installer users list only the leads allocated to their business.
- AC-18 They view a lead with its customer details.
- AC-19 They change a lead's status only within the installer's allowed set.
- AC-20 They cannot create, delete or reallocate leads.
- AC-21 They cannot view or change another business's lead, even by guessing its URL or ID.

### Users

- AC-22 Admin managers create, edit and remove managers and set their role. Staff managers cannot.
- AC-23 Installer admins create, edit and remove users in their own business and set their role. Staff cannot.
- AC-24 Nobody can remove their own account or downgrade their own role.

### Lead intake

- AC-25 An HTTP endpoint accepts a lead with its customer details (curl or Postman).
- AC-26 Invalid input gets clear error responses.
- AC-27 A successful submission creates the customer and the lead, with the lead in its initial status.
- AC-28 The endpoint is protected against anonymous abuse, and the method is documented.
- AC-29 An example request ships with the repo (curl in the README, plus a Postman collection).

### Deliverables

- AC-30 The app runs locally from the README alone, with seeded logins for every user type and role and two installer businesses.
- AC-31 The README covers setup, logins, submitting a test lead, decisions and assumptions, next steps and unfinished work, time spent, and how AI was used and checked.
- AC-32 The git history shows how the work was done: one PR per slice, merged with merge commits.

### Extras (only after the core is solid)

- E-1 Email the installer when a lead is allocated to them.

## Slices

| #   | Slice                                                                                                                      | Covers                 |
| --- | -------------------------------------------------------------------------------------------------------------------------- | ---------------------- |
| 0   | Setup: scaffold; remove registration, email verification and self-delete; Pint, PHPStan, lazy-loading guard; repo and docs | AC-1, 2, 4             |
| 1   | Data model, enums, factories, seeders                                                                                      | AC-11–13, 30 (partial) |
| 2   | Two portals, portal middleware, login redirect, home pages, route sweep test                                               | AC-3, 5–7              |
| 3   | Installers CRUD and profile                                                                                                | AC-8, 10               |
| 4   | Leads and customers CRUD, allocation, filters                                                                              | AC-11–16               |
| 5   | Installer portal: scoped list, lead view, status changes                                                                   | AC-17–21               |
| 6   | User management (managers, plus installer users from both portals)                                                         | AC-9, 22–24            |
| 7   | Intake API, protection, Postman collection and curl example                                                                | AC-25–29               |
| 8   | Allocation email                                                                                                           | E-1                    |
| 9   | README and fresh-clone check                                                                                               | AC-30–32               |

## Definition of done (per slice)

- Feature tests for the slice, including the attacker's view.
- `composer test` (Pint, PHPStan, Pest), `npm run check` and `npm run types:check` all pass.
- `docs/access-matrix.md` rows are updated.
- The PR includes evidence (screenshots, curl output, test summary), and `docs/time-log.md` has an entry.
