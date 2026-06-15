CCFD Project — Changes Summary

Overview

This document lists the code and configuration changes applied to the CCFD workspace to support hybrid ML outputs, investigator workflows, UI improvements, and smoke-testing utilities.

High-level changes

- Persist ML outputs and diagnostics into `fraud_results` (added `cluster_label` and `hybrid_log`).
- Standardize ML output variable names (`rf_probability`, `if_anomaly_score`, `rf_prediction`, `if_prediction`).
- Ensure gateway returns ML outputs in JSON responses for easier manual testing.
- Add a lightweight UI modal utility and replace inline string banners with modal popups.
- Add an admin "Run Test" button linking to the manual test page.
- Add seeded realistic transactions and fraud alerts to enable investigator review.
- Provide a `tools/smoke_test.py` script to run a sample transaction POST against the gateway.
- Add migration and schema updates in `init_db.php` and a migration SQL file (see migrations folder).

Files changed or added

- Modified: `api/gateway.php` — call predictor, persist ML outputs, ensure `cluster_label` & `hybrid_log` columns exist, return `hybrid_log` in response.
- Modified: `init_db.php` — added `cluster_label` (INT) and `hybrid_log` (TEXT) to `fraud_results` schema.
- Modified: `seeding.php` — seed sample transactions, create `fraud_results` entries with `cluster_label` and `hybrid_log`, create `fraud_alert` when appropriate.
- Added: `static/ui.js` — modal popup utility used by views.
- Modified: `views/management.php` — added "Run Test" button and modal-based success/error handling.
- Modified: `views/investigations.php` — extended open alerts query to include ML outputs; added "View" button showing ML details in modal.
- Added: `tools/smoke_test.py` — simple script to POST a sample transaction to the gateway.
- Added: `migrations/001_add_hybrid_log.sql` — migration SQL to add new columns (if needed).
- Added: `PROJECT_CHANGES.md` (this file) and `CHANGES_EXPLAINED.md` (detailed rationale file).

Verification steps

1. Start predictor microservice (ai_engine/predictor_service.py).
2. Start PHP server from repo root: `php -S 127.0.0.1:8000`.
3. Optionally run `php seeding.php` to populate realistic alerts.
4. Run `python tools/smoke_test.py` to POST a sample transaction.
5. Inspect database tables: `transactions`, `fraud_results`, `fraud_alert` to confirm persistence.

If anything fails, check web server logs and predictor output. If `cluster_label` or `hybrid_log` are not present, run the migration SQL in `migrations/001_add_hybrid_log.sql`.
