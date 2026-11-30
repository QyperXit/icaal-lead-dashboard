# Access matrix

Each rule from the brief → where it's enforced → the test that fails if it breaks. Rows marked _planned_ are filled in by the slice that builds them.

| AC          | Rule                                                                       | Enforced by                                   | Proven by                                                                                                  |
| ----------- | -------------------------------------------------------------------------- | --------------------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| 1           | Log in with email and password; log out                                    | Fortify                                       | `Auth/AuthenticationTest`                                                                                  |
| 2           | Reset a forgotten password by email                                        | Fortify `resetPasswords()`, `MAIL_MAILER=log` | `Auth/PasswordResetTest`                                                                                   |
| 4           | No self-registration                                                       | Fortify `registration()` removed              | `NoSelfServiceAccountsTest`                                                                                |
| 4           | No self-service account deletion                                           | `DELETE /settings/profile` route removed      | `Settings/ProfileUpdateTest::test_users_cannot_delete_their_own_account`                                   |
| 3           | Each user lands in their own portal                                        | _planned (S2)_                                |                                                                                                            |
| 5           | Wrong portal is refused (403)                                              | _planned (S2): portal middleware_             | _route sweep test_                                                                                         |
| 17          | Installers see only their business's leads                                 | _planned (S5)_                                |                                                                                                            |
| 21          | Another business's lead is 404 for view and change                         | _planned (S5)_                                |                                                                                                            |
| 19          | Installer status changes are limited to allowed transitions                | _planned (S5)_                                |                                                                                                            |
| 20          | Installers can't create, delete or reallocate                              | _planned (S2/S5)_                             |                                                                                                            |
| 8–10, 14–16 | Managers manage installers and leads                                       | _planned (S3/S4)_                             |                                                                                                            |
| 22–23       | Only admins manage users, within their own scope                           | _planned (S6)_                                |                                                                                                            |
| 24          | No removing yourself, no downgrading your own role                         | _planned (S6)_                                |                                                                                                            |
| 25–28       | Intake validates, creates new lead, is protected                           | _planned (S7)_                                |                                                                                                            |
| —           | `role`, `portal`, `installer_id`, lead `status` are never taken from input | Not in `#[Fillable]` on `User` and `Lead`     | `DataModelTest`: "ignores portal, role and installer_id…", "ignores status, installer_id and customer_id…" |

## Checked by hand, not by tests

- What the UI hides (buttons, nav items). Hiding is cosmetic; the server rules above are what count.
