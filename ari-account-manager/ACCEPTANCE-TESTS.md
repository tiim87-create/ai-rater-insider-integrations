# ARI Account Manager v0.1.0

2026-12-01 — staging site 259046232, page 1322 /my-account/. Plugin activation and publication verified via WordPress API. Owner reported PASS for all eight checks: page load, authenticated dashboard, display name, Community Space link, sign out, guest login form, repeat login, password recovery. Test account role not confirmed. No independent browser or cache isolation verification. Registration remains closed; production unchanged.

Next: profile editing with authenticated current-user-only updates, nonce validation, public pseudonym, no public email, technical account isolation. Then controlled email-confirmed registration, rate limiting, duplicate email handling and newsletter consent separation. Do not open public registration until acceptance.

## v0.2.0 — 2026-12-02
Staging activation verified 2026-12-01. Owner reported 8/8 PASS: pseudonym form, own email, save pseudonym, persistence after login, wpForo display synchronization, public profile hides email, empty pseudonym rejected, personal data hidden after logout. No independent cross-account cache or adversarial authorization testing. Production unchanged. Next: staging-only controlled registration with email verification, single-use expiring tokens, rate limits, duplicate handling, no automatic newsletter enrollment. Public registration remains closed pending tests.

## v0.3.0 — 2026-12-02
Staging plugin activation verified; owner reported Schema: 1. Initial registration email absent, exact cause unconfirmed. Fresh approved email succeeded; screenshot confirmed verification email delivery to inbox. Owner subsequently reported full registration flow working (password setup, activation, email login and community access). Diagnostic v0.3.1 source exists but deployment not confirmed. Outstanding: replay/expiry, duplicate and disallowed email, concurrent activation, cross-account cache isolation, newsletter consent/suppression, production sender and privacy review. Keep native registration closed and pilot restricted. No production rollout.

## v0.4.1 — 2026-12-02
Build run 46902668516 passed PHP lint and ZIP integrity. Active staging version verified via API. Owner acceptance: 7/7 PASS: native profile and activity links open; approved own topic and reply appear; publication links work; other users' topics/replies excluded in tested scenario; public profile does not disclose email. Empty states also observed. First-post moderation observed. Remaining: restricted/private/unapproved visibility, cross-account cache isolation, registration security gates, newsletter consent, subscriptions and notifications. Production unchanged. Remove test content before production rollout.

## v0.4.2 — 2026-12-02
Build run 46918890048 passed PHP lint and ZIP integrity. Active staging version verified via WordPress API. Owner acceptance 6/6 PASS: Favorites and Subscriptions links open, topic subscription works and appears in native Subscriptions, unsubscribe works, previous Community features continue working. Notifications remain native wpForo, no custom integration. Core Community integration functionally accepted; release security gates remain open. Next v0.5.0 MailPoet Newsletter Preferences, preserve explicit consent and suppression; no automatic editorial subscription. Production unchanged.

## v0.5.0–0.5.1 — 2026-12-02
Owner screenshots: v0.5.0 WordPress Users only displays Not subscribed (PASS); editorial membership with global Unconfirmed incorrectly displayed Not subscribed (FAIL). Diagnostic confirmed segment_id is list identifier and unsubscribes is historical events. v0.5.1 build 46932291844 passed lint and ZIP integrity; owner screenshot confirms Unconfirmed after fix (PASS). Subscribed, Unsubscribed, regression and consent/delivery tests remain open. No production changes.

2026-12-02: Owner screenshot confirms Subscribed status in v0.5.1 after administrative test status change. PASS for display only; actual consent and delivery not tested. Next: unsubscribe display and community regression.

2026-12-02: Owner screenshot confirms global Unsubscribed status displayed correctly in v0.5.1. Four primary display states observed across v0.5.0–0.5.1. Not subscribed regression on corrected version, list-specific unsubscribe, community access after unsubscribe, native consent and delivery remain unverified. Administrative status changes are not evidence of consent. Production unchanged.
