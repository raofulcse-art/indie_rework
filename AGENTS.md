# AGENTS.md

## Purpose

This file is the primary instruction set for AI-assisted development in this
repository. Read it before making changes. These instructions describe the
desired architecture; the current-state conflicts listed near the end must not
be resolved silently.

## Repository Baseline

- Backend: Laravel 12, currently verified as Laravel 12.67.0.
- Runtime: PHP 8.2 or newer, with PHP 8.4 currently installed.
- Authentication: Laravel session authentication with Laravel Breeze-style
  controllers, form requests, email verification, password reset, and Blade
  views.
- Authorization: `spatie/laravel-permission` 6.x is installed. `App\Models\User`
  uses `HasRoles`; Spatie's teams mode is currently disabled.
- Frontend build: Vite is already configured for the existing CSS and JavaScript
  entry points. Vite is an asset tool, not a reason to add a frontend framework.
- Tests: PHPUnit 11 through Laravel's test runner. Tests use an in-memory SQLite
  database, while the local runtime currently uses MySQL and database-backed
  cache, queue, and sessions.
- Database: Laravel migrations are the executable schema source of truth.
  `database/database.sql` is a design reference and must not be treated as the
  migration runner.

## Start-of-Session Checklist

Before meaningful work:

1. Read this file.
2. Read `README.md`, `docs/PROJECT_STATUS.md` when it exists, and the relevant
   product, business-rule, workflow, and decision documents under `docs/`.
3. Inspect `git status --short` and recent commits.
4. Trace the existing route, controller, request, model, policy, view, asset, or
   migration path before choosing an edit.
5. Identify open questions and architectural conflicts. Ask for clarification
   before a significant architectural change.

Do not assume that a proposed or draft document describes implemented behavior.
Accepted business rules and verified code/tests take precedence over proposals.

## Core Engineering Principles

- Use Laravel's built-in features and conventions whenever they are sufficient.
- Prefer straightforward, readable, maintainable code over speculative
  abstractions, design patterns, repositories, or service layers.
- Preserve working implementations unless there is a documented technical reason
  to replace them.
- Respect the Laravel and package versions already declared in `composer.json` and
  `package.json`.
- Do not add a dependency without explaining its necessity, alternatives, and
  maintenance impact. Do not silently install or introduce a framework.
- Keep changes focused. Do not reformat or refactor unrelated code.
- Use ASCII by default and follow the existing local style.

## Laravel Structure and Responsibilities

Follow the conventional Laravel structure:

- Routes define HTTP entry points and middleware composition.
- Controllers coordinate HTTP concerns and application workflows; they should not
  become large containers for business rules.
- Form Requests own request validation and request-specific authorization when
  appropriate.
- Models own entity representation, relationships, casts, scopes, and small
  cohesive domain behavior.
- Policies own model/resource authorization.
- Gates own application-wide abilities not naturally tied to a model.
- Middleware owns cross-cutting and route-level restrictions.
- Services are appropriate only for business logic that is genuinely complex,
  reusable, or needs a clear transaction/workflow boundary.
- Jobs and events are introduced only when asynchronous or event-driven behavior
  is justified.
- API Resources are used when an API response contract requires them.

Use dependency injection and named routes. Keep presentation logic in Blade and
business logic out of views. Do not force every feature into every layer.

## Frontend Rules

### Blade

- Blade is the frontend templating engine.
- Use layouts, components, sections, slots, and partials for reusable structure.
- Use escaped output by default and Blade authorization directives such as
  `@can`, `@cannot`, and `@canany` where appropriate.
- Keep business decisions in backend layers. Blade may render already-authorized
  state and simple presentation conditions.

### CSS

- Use plain standard CSS with reusable classes and a consistent naming convention.
- Do not introduce Tailwind CSS, Bootstrap, Bulma, Sass, Less, or another CSS
  framework or preprocessor.
- Keep styles organized by shared, page, or feature responsibility and avoid
  duplicating rules. Preserve the existing visual language unless a design change
  is explicitly required.

### JavaScript

- Use vanilla JavaScript and native browser APIs only.
- Do not introduce React, Vue, Angular, Svelte, Alpine.js, jQuery, Livewire, or
  another frontend framework/library.
- Keep JavaScript modular and maintainable. Prefer reusable functions, event
  delegation, progressive enhancement, and clear module boundaries.
- Avoid mixing substantial JavaScript into Blade templates.

Vite may continue to bundle existing entry points. It must remain an asset
pipeline, not an excuse to add a frontend framework.

## Authentication and Authorization

Use Laravel authentication for identity and Spatie Laravel Permission for
application-wide roles and permissions, such as `admin` and `player`.

- Never treat a global Spatie role as a team, organization, or resource-specific
  responsibility.
- Represent contextual responsibility with the relevant membership and domain
  relationships, such as team membership records.
- Use policies as the primary mechanism for model/resource decisions, including
  whether a user may update, delete, or manage a particular resource.
- Use gates only for abilities that are not naturally associated with a model,
  such as an application-wide administrative dashboard.
- Use middleware for route-level access restrictions when appropriate.
- Enforce every authorization decision on the backend. Authentication alone does
  not grant access.
- Use Blade authorization directives only for UI visibility; they are not a
  security boundary.
- Centralize authorization decisions and avoid duplicating complex conditions in
  routes, controllers, and views.
- Test both permitted and denied paths, especially for resource membership.

The current intended split is global Spatie roles/permissions plus team-scoped
membership checked by policies. Do not enable Spatie teams mode or create team
roles without an accepted architectural decision.

## Database and Eloquent

- Add schema changes through new Laravel migrations. Do not edit a migration that
  may have been deployed without discussing the consequence and migration path.
- Use Eloquent relationships, foreign keys, indexes, unique constraints, and
  appropriate deletion behavior to protect data integrity.
- Prevent N+1 queries with deliberate eager loading and query review.
- Use transactions when a workflow must update multiple records atomically.
- Keep `database/database.sql` aligned as a reference when the schema changes,
  but treat migrations as executable truth.
- Add or update factories, seeders, and tests when a schema or domain behavior
  requires them.
- Never commit real credentials or rely on seeded passwords in production.

## Security

Always consider authentication, authorization, CSRF, backend validation, mass
assignment protection, SQL injection, XSS, secure file handling, sensitive data,
and rate limiting. Never use frontend validation as a replacement for server-side
validation. Use Laravel and Eloquent parameterization rather than concatenated SQL.
Review logs, exceptions, seeders, and configuration for secrets before sharing or
committing changes.

## Testing and Verification

Use the configured PHPUnit test suite and add focused tests for meaningful
business behavior. Cover successful and unsuccessful flows, authorization
boundaries, validation failures, edge cases, persistence, and relevant database
constraints.

Run the narrowest relevant check first, then the broader suite when practical:

```text
php artisan test --filter=RelevantTest
php artisan test
npm run build
```

Do not claim a feature works without running an appropriate verification command.
Review the Git diff after implementation and distinguish pre-existing failures
from failures caused by the change.

## Documentation and Decisions

The repository's current documentation source is `docs/README.md`, with product
scope and vision under `docs/product/`, business rules under
`docs/business-rules/`, workflows under `docs/workflows/`, proposed ADRs under
`docs/decisions/`, and implementation tracing in `docs/flow.md` and the existing
`docs/descions.md` file.

The intended maintenance set is:

- `README.md`: project introduction and setup.
- `docs/PROJECT_STATUS.md`: verified implementation status and next task.
- `docs/DECISIONS.md`: accepted architectural decisions and reasoning.
- `docs/ROADMAP.md`: planned phases and future work when applicable.

Those three `docs/` files do not currently exist, and the repository instead has
the proposed ADR directory plus the intentionally preserved misspelling
`docs/descions.md`. Do not rename, create, or consolidate these documents merely
to satisfy this instruction file. Clarify the desired documentation migration
when documentation structure must change.

After a meaningful implementation task, update the applicable status, decision,
roadmap, flow, or business-rule document. Record completed, partial, pending,
and newly discovered work; never mark behavior complete without verification.
Do not add documentation noise for trivial edits. At session end, ensure the
documentation matches the verified implementation.

## Git Workflow

- Respect the current working tree and never overwrite uncommitted user changes.
- Keep changes limited to the requested task and use focused branches when the
  team's workflow requires them.
- Review `git diff` and relevant tests before handing off work.
- Use meaningful commit messages if asked to commit.
- Never commit, push, reset, or discard changes without explicit approval.

## Required Development Workflow

1. Understand requirements and inspect the existing implementation.
2. Read the relevant accepted documentation and identify affected files.
3. State the proposed approach, edge cases, and architectural implications.
4. Ask before significant architectural changes or new dependencies.
5. Implement incrementally using the smallest coherent change.
6. Run focused tests/build checks, then broader verification as appropriate.
7. Review the diff, update applicable documentation, and summarize decisions,
   changed files, verification, and remaining risks.

## Current Conflicts and Pending Clarifications

These are observed repository facts, not permission to change application code:

1. `package.json` includes Tailwind, Alpine.js, Axios, and related packages;
   `tailwind.config.js` exists; several existing Blade views use Tailwind utility
   classes; and `resources/js/app.js` imports and starts Alpine. This conflicts
   with the mandatory plain-CSS and vanilla-JavaScript architecture. Do not add
   more usage. Before removing existing usage or dependencies, obtain a decision
   and migrate the affected views/styles/scripts deliberately.
2. `composer.json` includes Laravel Breeze as a development dependency, and the
   current authentication implementation follows Breeze conventions. Breeze is
   not a frontend framework requirement by itself, so preserve the working auth
   flow unless a replacement is approved.
3. `docs/decisions/0001-frontend-stack.md` proposes Livewire and Tailwind and is
   marked `Proposed`; this conflicts with the mandatory Blade/plain CSS/vanilla JS
   rules. Treat the user's rules as the current instruction for new work, but do
   not silently rewrite the ADR or existing implementation. Clarify and record a
   superseding accepted decision before a migration.
4. The database seeder currently contains a literal admin email and passwords.
   Treat these as local-development concerns only; do not copy them into new
   code, expose them, or use this pattern for production credentials. Changing
   existing seed data requires a separate security-focused task.
5. The requested status/decision/roadmap filenames are absent or differ from the
   current documentation structure. Follow the documentation rule above and ask
   before restructuring it.

When a conflict affects a requested feature, stop at the nearest decision point,
explain the conflict and options, and ask for clarification rather than silently
changing the established application.