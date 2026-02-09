# Changelog

All notable changes to **ReadyLock (ردی لاک)** will be documented in this file.

The format is based on Keep a Changelog, and this project adheres to Semantic Versioning.

## [0.1.0] - 2026-02-09
### Added
- Plugin bootstrap (`readylock.php`) with environment checks (WooCommerce, PHP).
- Core orchestrator (`includes/class-readylock.php`) for safe incremental loading.
- Activator/Deactivator with default options and safe lifecycle behavior.
- Helpers for options, sanitization, roles, CTA URL.
- Capability `readylock_manage` granted to administrator and shop_manager.
- Public locked-message template + public CSS/JS.
- Access layer intercepting `get_post_metadata` to prevent locked meta leakage.
- Admin UI skeleton: Settings, Meta Locks, Plans, Locked Message.
- Admin settings saving endpoints via `admin-post.php` with nonce & sanitization.
- WooCommerce order listener to refresh user plan cache (scaffold).

### Notes
- Phase 1 uses WooCommerce core orders to infer plan ownership (no expiry/subscriptions yet).
- UI for locks/plans uses JSON editors initially; a graphical builder will follow.

