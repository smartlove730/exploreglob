# WhatsApp Focus Progress

Last updated: 2026-12-25

## Done

- Saved the staged implementation plan in `WHATSAPP_FOCUS_PLAN.md` before integration work.
- Confirmed `cellsswag@gmail.com` already has the admin role; no account-role mutation was needed.
- Replaced active product routes with admin authentication, WhatsApp screens and endpoints, and WhatsApp webhook routes. Blog, travel, social publishing, Drive, automation, and billing routes are no longer exposed.
- Set the home and post-login destinations to the WhatsApp dashboard and reduced the admin navigation to WhatsApp workflows.
- Updated the app display name to Rankly WhatsApp and configured the WhatsApp Graph API default as v26.0.
- Applied the WhatsApp schema migrations needed for accounts, phone numbers, contacts, templates, conversations, messages, campaigns, and auto-replies. Left unrelated pending migrations untouched.
- Added an additive migration making contact opt-in default false. New/imported contacts remain opted out unless the admin explicitly confirms consent; outbound API template sends require an explicit `opted_in` confirmation and an approved template.
- Added configurable API-token protection for the outbound template API. No token is set in source or local environment.
- Added Meta webhook HMAC signature checks and removed logging of webhook message contents, contact numbers, verify tokens, and registration PINs.
- Removed WhatsApp webhook wallet billing logic and updated the worker configuration to listen on the WhatsApp queue.
- Made Embedded Signup show setup requirements and return a clear configuration error when Meta credentials are absent.
- Kept `/app/settings` as a compatibility redirect to `/admin/whatsapp/settings`; verified it redirects to login without an authenticated session.
- Confirmed `php artisan route:list` exposes the WhatsApp surface and one WhatsApp API route; `GET /login` returns HTTP 200 locally. Rendered the settings view under the admin account successfully. `php artisan migrate:status` confirms the WhatsApp migrations and the opt-in migration are applied.

## Left / external prerequisites

- Configure these server environment values from the Meta app: `WHATSAPP_APP_ID`, `WHATSAPP_APP_SECRET`, and `WHATSAPP_CONFIG_ID`. Set `WHATSAPP_WEBHOOK_VERIFY_TOKEN` and `WHATSAPP_API_TOKEN` to strong secrets as well.
- Complete Meta app setup, required WhatsApp permissions, production HTTPS callback registration, and business/phone-number onboarding. Those external credentials and account access are not available in this workspace, so live Embedded Signup, Graph API sends, and webhook delivery could not be exercised.
- Start/reload the deployment worker using the updated `deploy/supervisor/laravel-worker.conf` so queued campaign sends are processed on the `whatsapp` queue.
- Verify settings save, contact import, template send, and webhook round trips against the configured Meta app. The settings view renders under the admin account locally; this environment has no Meta credentials for live API flows.

## Verification notes

- The local login page returned HTTP 200, `/app/settings` redirected to the protected WhatsApp settings screen, and the settings view rendered under the admin account.
- The route list includes the WhatsApp dashboard, settings, templates, contacts, campaigns, inbox APIs, auto-replies, and the protected template-send API. Unrelated product routes are absent.
- Migration status shows WhatsApp migrations in batch 28 and the opt-in default migration in batch 29. Email verification, Facebook ID, WhatsApp access flag, and wallet/billing migrations remain pending because they are outside this focused setup.
- Existing Laravel logs contain old unrelated caption-generation errors, but no settings error entry. The settings controller/view rendered successfully when invoked under the admin account.
