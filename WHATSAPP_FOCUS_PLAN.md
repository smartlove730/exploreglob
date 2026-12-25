# WhatsApp Business API Focus Plan

## Goal

Configure Rankly as a single-purpose WhatsApp Business API application. The primary admin account is `cellsswag@gmail.com`. The primary workflow should cover WhatsApp account/number connection, templates, contacts and groups, campaigns, conversations, auto-replies, reporting, and account settings.

## Scope and safeguards

- Keep shared authentication, role checks, database infrastructure, queue support, and the WhatsApp module dependencies needed for a working application.
- Remove or disable unrelated product surfaces such as blogs, travel content, Facebook/Instagram publishing, Google Drive automation, SaaS billing, and general marketing pages from the active product experience.
- Preserve WhatsApp application tables, migrations, webhook routes, background jobs, and configuration.
- Do not drop unrelated database tables or delete historical data as part of this pass. Remove functionality from the active routes and UI first so it can be reviewed safely.
- Keep Meta credentials and secrets in environment configuration; do not write credentials into source control.
- Make `cellsswag@gmail.com` the configured admin through existing user/role mechanisms, verifying the account before changing stored data.

## Planned phases

1. **Inventory and baseline** — map WhatsApp routes, controllers, views, models, jobs, migrations, configuration, authentication, and remaining non-WhatsApp entry points. Confirm the current schema and admin account state.
2. **Focus the app shell** — make WhatsApp the home/dashboard destination after login; simplify navigation to WhatsApp workflows and account/logout; remove public blog/marketing and unrelated product navigation from the active experience.
3. **Constrain active routes** — keep only auth, WhatsApp UI/API, WhatsApp webhooks, and shared account endpoints required by those flows. Keep non-WhatsApp code in the repository for now, but prevent it from being reachable through the product routes.
4. **Admin and configuration** — ensure the specified email has the admin role; check environment/configuration and runtime dependencies used by Embedded Signup, Cloud API, webhooks, queues, and messaging.
5. **Workflow review and fixes** — trace connect/register, sync, template sync/send, contacts/groups/import, campaigns, inbox/conversations, auto-reply, reports, and settings end-to-end. Fix integration blockers found in source and runtime paths.
6. **Verification and handoff** — run focused route/view/runtime checks, document required Meta setup and remaining external prerequisites, update `WHATSAPP_FOCUS_PROGRESS.md`, and report completed and remaining work.

## Initial findings

- The app already has a substantial WhatsApp module under `admin/whatsapp`, including phone numbers, templates, reports, campaigns, contacts, conversations, settings, and auto-reply.
- The route file still exposes substantial blog, travel, Facebook/Instagram, Google Drive, automation, billing, and SaaS functionality.
- Shared login/role middleware and the WhatsApp account models should be preserved.
- MySQL is available. The reviewed WhatsApp migrations and the contact opt-in-default migration have now been applied. Unrelated pending migrations remain unapplied.

## Implementation status

- Active routes and admin navigation now focus on WhatsApp workflows and authentication.
- Local admin account already matches the requested address and role.
- App branding, Graph API default, WhatsApp queue worker configuration, webhook verification, and contact opt-in defaults have been updated.
- Remaining live integration work depends on Meta app credentials, business onboarding, public HTTPS webhook registration, and a running deployment worker. Track specific prerequisites in `WHATSAPP_FOCUS_PROGRESS.md`.

## Acceptance checks

- Logging in as `cellsswag@gmail.com` reaches a WhatsApp-first dashboard.
- The active navigation exposes the WhatsApp workflows without unrelated product sections.
- Unrelated feature routes are no longer reachable through the active app routes.
- WhatsApp workflows remain reachable and their route names/authorization remain consistent.
- Required external Meta setup and any unfinished integration blockers are recorded in the progress file.
