# MailPoet integration v0.5.0

2026-12-02: staging API confirms MailPoet and MailPoet Premium 5.47.0 active. Account Manager 0.4.2 accepted.

Use MailPoet API v1 only; resolve exactly one explicitly configured editorial list named AI Rater Insider Newsletter, never WordPress Users. Current sole subscriber WordPress account email is the only lookup key. No arbitrary email input, no contact IDs exposed, no direct SQL, no auto-enrollment. Distinguish global contact status from list-specific subscription status; unknown, bounced, inactive or ambiguous states fail closed. Do not equate missing contact with API failure. Preserve suppression and explicit double opt-in. Prefer native MailPoet subscription form and native email preference/unsubscribe links until API behavior is verified. No staging sends until sending configuration and test recipient isolation are verified. No production changes.

Acceptance: absent contact, WordPress Users only, unconfirmed, subscribed, unsubscribed, suppressed, API unavailable, duplicate list names, guest/admin isolation, registration without editorial opt-in, confirmation and unsubscribe; two-account cache isolation. Verify staging list and native form configuration before enabling any write path.

## Installed API evidence — 2026-12-02
Owner diagnostic output v0.4.3: getLists delegates to segments->getAll(); exact editorial list matches [{id:4,type:default}]. getSubscriber delegates to subscribers->getSubscriber(email). getSubscriberLists unavailable. subscribeToList and unsubscribeFromList delegate to plural methods; addSubscriber delegates to subscribers service. Return schema and list-specific status semantics not yet established. Do not infer editorial consent from global contact status. No write path enabled.
