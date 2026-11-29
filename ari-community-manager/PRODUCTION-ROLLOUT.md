# Community production rollout — 2026-11-29
Production site 254480037: live API confirms wpForo and both community plugins absent, community and community-guidelines slugs absent, contact page 88 published. NTA Bridge 0.2.2, Akismet, MailPoet active; preserve all existing integrations and data.
Owner confirms Emerging Topics tested on staging. Other guest/member, registration/email, moderation, private/unapproved and cache tests not individually evidenced.
## Release sequence
1. Confirm production backup and recovery point; export staging wpForo settings securely (no secrets in repository). Do not push entire staging database.
2. Archive exact tested Portal 0.6.0 and Manager 0.5.0 sources and checksums; inspect staging-only write guard and URL/page-ID assumptions. Prepare reviewed production-compatible release; do not bypass guard blindly.
3. Install matching wpForo version, keep registration disabled, configure profiles, access, email, spam control and no CAPTCHA. Verify service account isolation without changing integration WordPress roles.
4. Create production forums from registry using create-only dry run; 4 vendors, 44 project/operational forums. No staging test posts or users migrated. Verify permissions and Extended Layout.
5. Recreate dedicated wide template and portal/guidelines pages with production IDs and URLs; test shortcodes and routes before publishing navigation. Preserve existing homepage and navigation markup outside targeted edits.
6. Test guest/member access, private/unapproved exclusion, cache isolation, registration/email, moderation, links and emerging tags. Ensure privacy notice covers forum. Remove only designated test content.
7. Publish navigation and homepage link; open registration after acceptance. Rollback: close registration, remove entry links, revert targeted page/template edits, disable custom portal if necessary; preserve real user content. Restore full backup only if necessary with awareness of later production changes.
No production mutations performed. Backup and source verification outstanding.
