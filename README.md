# Beehive User Management UI

Install `vnrlabs/user-management-ui` in a Laravel 13 host on PHP 8.5. Configure User Management's account model and schema, Access Control's permission schema, native authentication, and an audit recorder for mutations. The UI uses Foundation, UI Shell, and Access Control UI.

Publish config with `php artisan vendor:publish --tag=user-management-ui-config`. The default route prefix is `admin/users`. Additional browser middleware runs with native web and auth. Configure enabled, required and alternative identifier groups. Each alternative group must contain at least two enabled identifiers. Email is required by default, username is optional, and mobile is disabled.

Run `composer validate --strict --no-check-lock` and `composer --working-dir=tests/ci test` here.

Credential submission tokens are bound to the authenticated session, operation and account. Configure a shared, atomic cache store across workers. The guard atomically claims a token for its remaining lifetime. It stores no credentials. Generated passwords are consumed only after the outermost database commit and rendered in a direct no-store response. A lost response or expired token requires a fresh authorized operation.

Opt into browser restriction rendering with `BrowserRestrictionRenderer::register($exceptions)` in Laravel's `withExceptions` configuration. Register host-selected public reasons once in Foundation's `ProblemMappingRegistry` and set `restrictions.routes` to literal reason codes and local named routes. Supply an optional request matcher for the browser pipeline. JSON and API errors remain with the host's Foundation renderer. The adapter never chooses restrictions or creates an authenticated session.

## Host integration

- Use a User Management account model compatible with Access Control for integrated grants. Extend the configured Eloquent account model with Laravel's Authorizable contract and trait and the host's Spatie HasRoles trait. The adapter supplies a scoped default `accessAccount` route binding. A host may replace it through Laravel.
- User routes use the `user-management-ui.users.*` names under the configured prefix. Password routes use `user-management-ui.password.*`. Password change accepts only the signed-in account. `redirects.after_password_change` selects a local named destination. Lifecycle and verification mutations use confirmation forms and native CSRF protection.
- Combined creation uses the configured account connection and the protected owning services. Configure account, grant and audit writes on that compatible connection if the operation must roll back atomically. Role and direct permission edits remain independent forms.
- The details extension slots are `user-management-ui.user.details.before`, `.actions`, and `.after`. Each receives only `userId`. Contributions authorize and scope their own data. Audit UI may contribute an authorized link when installed separately.
- Configure `support.email`, `support.route`, and `support.logout_route` as needed. Only POST routes qualify for sign-out. Presentation follows the registered host restriction reason. A direct visit to a restriction destination displays generic help.
- Use Laravel's native package view and translation overrides and UI Shell's theme setting. Include `@source '../../vendor/vnrlabs/user-management-ui/resources/views';` and the Access Control UI source in the host Tailwind stylesheet.

The standalone test host exercises the core-backed account and credential workflows, signed embedded role submission, audit rollback, and optional details slots without installing the optional presentation packages.

## Standalone CI

Run `composer --working-dir=tests/ci test` with PHP 8.5, Git and Composer. The test fixture fetches the pinned standalone dependencies into a temporary directory. Development aliases exist only in the clean consumer fixture. See [migration provenance](MIGRATION_PROVENANCE.md) for the original source revision.
