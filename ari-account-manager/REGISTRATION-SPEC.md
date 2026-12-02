# Registration v0.3.0 — implementation specification
2026-12-02. Staging only; native public registration remains disabled.
- Pilot restricted to explicitly configured test email addresses; fail closed if no allowlist. No CAPTCHA.
- Request email and pseudonym, validate server-side; generic response for duplicate or disallowed email. No account creation yet.
- Store pending requests in a dedicated server-side table with unique token digest, expiry (30 minutes), normalized email, pseudonym and state. Generate tokens with random_bytes(32); never log raw tokens. Expire and purge pending records.
- Verification GET only renders confirmation; POST with nonce and token sets password and consumes token atomically. Avoid third-party assets and referrer leakage on verification page. No auto-login; redirect to native login after success.
- Generate opaque unique WordPress username; never use email as public slug. Explicit subscriber role. Recheck email uniqueness at activation, handle concurrent requests and failures without granting access.
- Rate-limit per email and trusted client IP plus global ceiling; do not trust arbitrary forwarded headers. Generic responses; no marketing subscription.
- Use wp_mail for transactional verification; test actual delivery and sender separately from MailPoet campaigns. No automatic editorial list enrollment.
- Verify wpForo role sync, public profile privacy, duplicate email, expired/replayed token, invalid nonce, simultaneous activation, password reset, cache isolation, guest access, technical role preservation and newsletter suppression.
- Release gates: code review, PHP lint, staging tests, explicit production rollout decision. No production changes.
