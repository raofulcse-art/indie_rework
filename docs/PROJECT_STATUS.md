# Project Status

**Last reviewed:** 2026-11-15

This document records the verified state of the repository. Product documents
under `docs/` are often drafts or proposals; they describe intended behavior and
are not evidence that a feature is implemented.

## A. Project Overview

### Project name

The repository describes the product as **Indie Football**. The current UI uses
the **TeamArena** brand in several views. A canonical product name has not been
formally established.

### Purpose and intended users

The draft product vision describes a platform for grassroots football communities
to manage teams, players, tournaments, fixtures, and match results. Intended users
are:

- Players who participate in teams and may link an account to a player profile.
- Team owners and managers who maintain staff, rosters, and match submissions.
- Tournament administrators who organize competitions and resolve disputes.
- System administrators who manage platform-wide access.

The product vision and MVP scope are both marked `Draft`, so these purposes and
user groups remain subject to product confirmation.

### Currently visible functionality

The implemented application currently provides a public landing page, Breeze-style
account authentication, email verification, password recovery, profile management,
and an authenticated dashboard that displays feature sections according to the
user's seeded permissions. The dashboard feature links currently return to the
dashboard; they do not implement team, tournament, or match workflows.

## B. Technology Stack

| Area | Verified technology | Status and evidence |
| --- | --- | --- |
| Backend | Laravel 12.67.0 | Installed and verified with `php artisan --version`. |
| Language | PHP 8.4.0 locally; `composer.json` requires PHP `^8.2` | Runtime version is local-environment evidence, not a deployment guarantee. |
| Database | MySQL in the current local runtime; SQLite in-memory for PHPUnit | The active `.env` was not inspected. Runtime configuration was obtained from Artisan and test configuration. |
| Authentication | Laravel session guard, Eloquent user provider, Laravel Breeze-style controllers and Blade views | Implemented in `config/auth.php`, `routes/auth.php`, and `app/Http/Controllers/Auth/`. |
| Authorization | Spatie Laravel Permission 6.x; Laravel `@can`/`canAny` checks in the dashboard | `User` uses `HasRoles`; global roles and permissions are seeded. No resource policies are currently present. |
| Templates | Laravel Blade layouts, components, and views | Implemented under `resources/views/`. |
| CSS | Existing hand-written CSS plus existing Tailwind utility classes in some Breeze views | This is an architectural inconsistency: Tailwind is installed and configured, although the repository instructions require plain CSS for new work. |
| JavaScript | Vite entry point with Alpine.js imported and started | This is an architectural inconsistency: the repository instructions require vanilla JavaScript for new work. |
| Asset build | Vite with `laravel-vite-plugin` | Inputs are the app, welcome, dashboard CSS files and `resources/js/app.js`. |
| Testing | PHPUnit 11 through Laravel's test runner | Feature coverage exists for auth, profile, and dashboard permissions; one unit example remains. |
| Important packages | `laravel/framework`, `spatie/laravel-permission`, `laravel/breeze`, Vite, Alpine.js, Tailwind packages, Faker, Pint, Sail, Pail, Mockery | Some are development or build dependencies and are not necessarily application runtime features. |

The repository also includes Axios, PostCSS, Autoprefixer, and Concurrently as
frontend/build dependencies. No React, Vue, API client application, or separate
SPA is present.

## C. Architecture Overview

### Application organization

This is a conventional Laravel application. `public/index.php` bootstraps the
application through `bootstrap/app.php`. Routes, controllers, form requests,
models, migrations, Blade views, and Vite assets use Laravel's standard locations.

### Routing

- `routes/web.php` defines the public home page, verified authenticated dashboard,
  and authenticated profile routes.
- `routes/auth.php` contains guest registration/login/password-reset routes and
  authenticated email-verification, password-confirmation, password-update, and
  logout routes.
- The dashboard is currently a closure route returning a Blade view.
- No API routes or domain feature route groups are present.

### Controllers, requests, and models

Authentication is handled by Breeze-style controllers under
`app/Http/Controllers/Auth/`. `ProfileController` coordinates profile display,
updates, and account deletion. `LoginRequest` handles login validation,
authentication, and rate limiting; `ProfileUpdateRequest` handles profile update
validation.

The only application model currently present is `App\Models\User`. It supports
factories, notifications, password hashing/casts, email verification, and Spatie
roles. No team, player, tournament, match, roster, invitation, or result models
are currently implemented.

### Frontend organization

Blade layouts and components provide shared authenticated and guest structures.
Landing, authentication, and dashboard styling is split across
`resources/css/welcome.css`, `resources/css/app.css`, and
`resources/css/dashboard.css`. Vite builds these assets and the JavaScript entry
point. Existing Breeze views still contain Tailwind utility classes and Alpine
directives.

### Database relationships

The only application-level relationship currently evidenced is the User-to-role
and User-to-permission polymorphic relationship supplied by Spatie Permission.
The team-scoped relationships described in the draft documentation have not yet
been created in code.

## D. Development Progress

### Completed

These items have implementation and focused feature-test evidence:

- Laravel application bootstrap and conventional web routing.
- User registration with password hashing and default `player` role assignment
  through the current seeder-backed flow.
- Session login and logout, including login throttling in `LoginRequest`.
- Email verification and verified-user protection for `/dashboard`.
- Password reset and password confirmation flows.
- Authenticated profile display and profile updates.
- Account deletion requiring the current password.
- Spatie roles and permissions schema/configuration, with seeded `admin` and
  `player` roles.
- Permission-filtered dashboard rendering for seeded player and admin users.
- Vite asset configuration and current landing/auth/dashboard presentation.

“Completed” here means the relevant code path is present and covered by the
existing tests; it does not mean the complete product vision is delivered.

### In Progress

The following are partially implemented or visibly scaffolded:

- Dashboard feature navigation: permission-labelled sections are rendered, but
  their actions point back to the dashboard and have no domain workflow behind
  them.
- Authorization architecture: global Spatie roles/permissions are wired, but
  resource-specific policy authorization cannot yet be implemented because the
  resource models and policies do not exist.
- Frontend architecture: custom CSS and Blade presentation exist alongside
  Tailwind and Alpine remnants. The desired plain-CSS/vanilla-JavaScript state
  has not been reached.
- Product and architecture decisions: the documentation set is still largely
  marked `Draft` or `Proposed`, including the frontend and authorization ADRs.

### Pending

The following are documented in the draft MVP scope but have no corresponding
domain implementation in the current codebase:

- Team creation, management, staff, rosters, and invitations.
- Player profiles and player-to-user account linking.
- Tournament creation, team enrollment, and match scheduling.
- Match result submissions, automatic agreement publication, disputes, and
  audited corrections.
- Policies and tests for team-scoped and tournament-scoped authorization.
- Audit history for published-result corrections.
- Product decisions still marked open in the vision, authentication rules,
  authorization matrix, and match-result workflow.
- Release-readiness work including security, accessibility, end-to-end, and
  deployment checks.

## E. Database Status

### Current tables

- `users`: authenticated user records, unique email addresses, password and email
  verification state.
- `password_reset_tokens`: password reset token storage keyed by email.
- `sessions`: database-backed session payloads and activity data.
- `cache`, `cache_locks`: Laravel database cache support.
- `jobs`, `job_batches`, `failed_jobs`: Laravel queue support.
- `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, and
  `role_has_permissions`: Spatie Permission's global role/permission storage.

There is a second sessions migration that avoids recreating the table when it
already exists. No team, player, tournament, match, roster, invitation, or audit
tables are present.

### Constraints and relationships

- `users.email` is unique.
- Permission and role names are unique within their guard.
- Spatie pivot tables use composite primary keys and foreign keys to roles and
  permissions, with cascading deletes for those package-owned relationships.
- Session, cache, and queue tables include the indexes required by their Laravel
  drivers.
- No application domain foreign keys or relationship constraints exist yet.
- No soft-delete columns or `SoftDeletes` usage were found.

Laravel migrations under `database/migrations/` are the executable schema source
of truth. `database/database.sql` is documented as a design reference rather than
the migration runner.

## F. Authentication and Authorization Status

Authentication uses Laravel's `web` session guard and Eloquent `User` provider.
Registration, login, logout, email verification, password reset, password update,
and password confirmation routes are present. Login attempts are rate limited, and
the dashboard requires both `auth` and `verified` middleware.

The seeder defines the global roles `admin` and `player`, plus permissions for
team, tournament, and result actions. The dashboard uses those permissions to
control visible sections. New registrations are assigned the `player` role by the
current registration flow.

No `app/Policies` directory or application policy classes are currently present.
No custom gates were identified in the inspected application structure. Resource-
specific authorization for teams, tournaments, matches, and results is therefore
not implemented. The draft authorization documentation proposes team-scoped
membership records and policies, but those records and policies do not yet exist.

## G. Known Issues and Technical Debt

- Dashboard actions are placeholders: visible feature cards do not lead to
  implemented feature workflows.
- The domain model and schema are absent for the primary product scope.
- Resource-specific policies, gates, and authorization-boundary tests are absent.
- Existing Tailwind utility classes, Tailwind configuration/dependencies, and
  Alpine usage conflict with the repository's mandatory plain CSS and vanilla
  JavaScript rules. This should be resolved through an explicit migration plan,
  not an incidental cleanup.
- `docs/decisions/0001-frontend-stack.md` proposes Livewire/Tailwind but remains
  `Proposed`, which conflicts with the current repository instructions.
- The database seeder contains literal development account credentials. Their
  values are intentionally not reproduced here; they should not be used for
  production access or copied into new code.
- The current test suite does not cover the unimplemented domain workflows,
  domain data integrity, policies, or end-to-end browser behavior.
- Product and business-rule documents contain unresolved questions and proposed
  authorization outcomes. These require acceptance before implementation.
- The landing page copy mentions capabilities such as booking pitches and
  tracking stats that are not implemented in the inspected application. Treat
  those statements as marketing copy, not verified functionality.

No additional runtime bug is asserted here without a failing test or stronger
code-level evidence.

## H. Recent Development Activity

Recent commits show the following progression:

- `7a54d5a` — created `AGENTS.md`.
- `ad6b264` — added featured items to the dashboard.
- `b8d9a5e` — created development decisions and application flow documentation.
- `3cc1684` — styled the dashboard structure.
- `72bc819` — separated welcome-page and dashboard styles.
- `a637a60` — created the main menu.
- `1fba04a` — added roles and permissions.
- `104bb50` — resolved a Page Expired problem.

The current branch is `main`, aligned with `origin/main` at review time. The
working tree was clean before this documentation change.

## I. Important Architectural Decisions

The following decisions are documented, but their status must be respected:

- Laravel migrations are the executable database source of truth; the SQL file
  is a design reference. See `docs/decisions/0003-database-strategy.md`.
- The proposed authorization split is global Spatie roles/permissions plus
  team-scoped membership and policies, with Spatie teams mode disabled. See
  `docs/decisions/0002-authorization-strategy.md`.
- The frontend ADR proposes Livewire and Tailwind, but it is marked `Proposed` and
  conflicts with the current repository instruction requiring Blade, plain CSS,
  and vanilla JavaScript. See `docs/decisions/0001-frontend-stack.md`.
- Implementation tracing and decisions are maintained in `docs/flow.md` and the
  existing intentionally misspelled `docs/descions.md`.

There is no `docs/DECISIONS.md` file at the time of review.

## J. Current Development Focus

- **Current phase:** Foundation / early MVP preparation. This is based on the
  implemented authentication, permissions, dashboard shell, and draft MVP
  release plan; no formal phase marker is present in the repository.
- **Current task:** Not established. The code and commit history do not identify
  an active issue or explicitly selected next task.
- **Logical next task:** Confirm the product and frontend/authorization decisions,
  then implement the first accepted domain slice, most likely teams and players,
  with migrations, models, policies, routes, UI, and tests.
- **Prerequisites:** Accept the relevant draft business rules and open questions;
  resolve the Livewire/Tailwind proposal versus the Blade/plain-CSS/vanilla-JS
  instruction; define team/player relationships and resource authorization; and
  establish the intended documentation status workflow.

The logical next task is a recommendation, not an established project commitment.

## K. Documentation Maintenance

This is a living status record. Update it after meaningful development work, and
keep completed, in-progress, pending, known-issue, and current-focus statements
consistent with verified code, tests, accepted product rules, and recent Git
history. Do not mark functionality complete based only on a route, migration,
permission label, or visual placeholder.