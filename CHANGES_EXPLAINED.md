CCFD — Detailed Changes and Rationale

This file explains what was changed, where, and why. Use it as a reference for code review and for the panel demo.

1) `api/gateway.php`
- What: Persisted model outputs (`rf_probability`, `rf_prediction`, `if_prediction`, `if_anomaly_score`), added `hybrid_log` persisted to `fraud_results`, ensured `cluster_label` column exists and persisted.
- Why: Investigators and auditors need the ML outputs to explain decisions. Storing `hybrid_log` provides a human-readable trace of the hybrid decision (RF + IF + rules).
- Notes: Gateway now returns `hybrid_log` in its JSON response to make manual testing easier.

2) `init_db.php`
- What: Added `cluster_label INT DEFAULT 0` and `hybrid_log TEXT` to `fraud_results` create script.
- Why: Make schema include new fields persistently for fresh DB initializations. Backfilled older DBs are handled by runtime ALTERs in `gateway.php`.

3) `seeding.php`
- What: Seeds realistic transaction records and corresponding `fraud_results` rows with `cluster_label` and `hybrid_log`. Creates `fraud_alert` rows for high-probability frauds.
- Why: The investigators' UI needs example alerts to review; seeded data mimics real cases so panel demos and testing are meaningful.

4) `static/ui.js` and views updates
- What: Added a lightweight modal utility and replaced string banners with modal popups on `management.php` and `investigations.php`. Added a "View" button on alerts to show detailed ML outputs in a modal. Added an admin "Run Test" button linking to `test_manual.php`.
- Why: Modal popups are clearer and consistent for analysts. The detailed modal shows `rf_probability`, `if_anomaly_score`, `cluster_label`, `hybrid_log`, and rule outputs for faster investigations during demos.

5) `tools/smoke_test.py`
- What: A small Python script to programmatically POST a transaction payload to the gateway endpoint and print the response.
- Why: Enables reproducible local smoke tests without manually using the UI. Run after starting the PHP server and predictor.

6) Migrations
- What: `migrations/001_add_hybrid_log.sql` includes `ALTER TABLE` statements to add `cluster_label` and `hybrid_log` for existing DBs.
- Why: Some production-like setups prefer explicit migrations rather than runtime ALTERs.

Operational notes
- The gateway prefers the predictor microservice on `127.0.0.1:5000`. If unavailable, it will only use a CLI predictor when `ALLOW_CLI_PREDICTOR=1` is set in the environment.
- The gateway increases curl timeout to 2s to tolerate slight delays; adjust if needed.
- Runtime ALTERs require the DB user to have `ALTER` privileges. If your DB user is restricted, run the migration SQL manually.

How to verify end-to-end
1. Start predictor: `python ai_engine/predictor_service.py`
2. Start PHP server: `php -S 127.0.0.1:8000`
3. Optionally seed: `php seeding.php`
4. Run smoke test: `python tools/smoke_test.py`
5. Check DB and UI: `transactions`, `fraud_results` (look for `hybrid_log`), `fraud_alert`. Use `views/investigations.php` to view details.

If you'd like, I can also:
- run the smoke test for you once the PHP server is started here, or
- produce a single-file export (ZIP) of the workspace with the applied changes for offline review.
