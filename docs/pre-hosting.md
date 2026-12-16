# TalentSys pre-hosting runbook

The launch target is 500 active users at once. Run the load and registration tests on an isolated staging copy with synthetic FSKTM accounts, the same PHP worker configuration and MySQL version planned for hosting, and a mail sink. Use the hosted results to make the capacity decision.

## Prepare the release

1. Select the latest PHP 8.4 patch available on the host for web requests, CLI commands, and background workers. Set the web root to `public/`, configure HTTPS, and use `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL`, and `SESSION_SECURE_COOKIE=true` for production. Provision the app key and database and mail credentials in the host's secret settings. Verify the application health route at `/up`.
2. Build frontend assets with `npm ci` and `npm run build`. Publish the build manifest and assets with the release. Laravel uses the compiled assets in production even if a local Vite development server created `public/hot`. Run `composer install --no-dev --optimize-autoloader` and `composer check-platform-reqs --no-dev` on the host. The Excel export requires PHP's GD and ZIP extensions. Run `php artisan optimize` after the production configuration is present. On a clean MySQL install, run the clusters-table migration first as described in [the setup guide](../README.md).
3. Run `composer audit --locked --no-dev` and `npm audit` in a networked checkout. Resolve or document the impact of high and critical findings before allowing production traffic. Run `php artisan test` against the release candidate in an isolated test environment.
4. Smoke-test logins for all four roles, signup and password reset, activity registration, both proof submission paths, review and correction, and PDF and Excel downloads. Verify email delivery to controlled test mailboxes and confirm exported files open. Use the same PHP and web server upload limits as production and test a 2 MB certificate plus five 500 KB photos in one submission.

## Move existing student evidence

Take a database backup and a backup of both storage roots before upgrading a deployment with existing data. Keep backups outside the web root. In maintenance mode, deploy the new code, run outstanding migrations, and then run:

```sh
php artisan evidence:privatize
php artisan evidence:privatize --check
```

The first command copies legacy evidence to private storage, verifies each copy, and retires the public copy. Record paths and shared participation evidence stay linked. If a conflict is reported, reconcile the copies from backup and retry. The check must report zero public evidence files before reopening the site.

Apache's bundled rewrite rules deny the old evidence URLs. For Nginx, put the following in the TalentSys server block. Apply the same path denial on any proxy or CDN and purge older cached copies.

```nginx
location ~* ^/storage/(certificates|event_photos)(/|$) { return 404; }
```

In staging, confirm signed-out visitors and unrelated students and staff are denied, while the student, assigned lecturer, and coordinator can open their permitted evidence. Use the normal review screens and verify that files are never served from the offline cache.

## Rehearse 500 active users

Use a separate empty MySQL database, separate storage, `APP_ENV=testing`, and an isolated application URL. Leave CSRF and authentication enabled. Configure a disposable mail sink and production-like database, session, and PHP worker settings. Keep the bcrypt setting equivalent to production for timing runs.

With a random test password of at least 16 characters in the `TALENTSYS_LOAD_PASSWORD` environment variable, prepare the database:

```sh
php artisan migrate --path=database/migrations/2026_06_10_000003_create_clusters_table.php
php artisan migrate
php artisan db:seed --class=ReadinessSeeder
```

The seeder adds 500 synthetic logins to the normal demo. It prints the ID of a fresh activity with 50 places. From a separate load generator running Node.js 24, set `TALENTSYS_TEST_URL` to the isolated server's origin, set `TALENTSYS_TEST_ISOLATED=yes`, and use the same `TALENTSYS_LOAD_PASSWORD`.

```sh
node scripts/readiness/load.mjs smoke
node scripts/readiness/load.mjs peak
TALENTSYS_SEAT_ACTIVITY_ID=<printed-activity-id> node scripts/readiness/load.mjs seats
```

In PowerShell, set `$env:TALENTSYS_SEAT_ACTIVITY_ID` before running the last command.

- **Smoke** signs in five students and exercises the read flow. **Peak** ramps through 50, 100, 250, and 500 active sessions. It keeps 500 sessions scheduled for at least 30 minutes and reports time and unexpected errors by route. The initial gate is p95 at or below 1 second for common read requests during the 500-user window and fewer than 1% unexpected requests over the test.
- **Seats** submits 100 student registrations for the 50 remaining places. Run it against a fresh fixture each time. Expect 50 successful registrations and 50 full notices. Verify the final roster has 50 distinct students.
- For a smaller functional check, use `seats-smoke` with a fresh activity that has one place remaining. It submits two requests and expects one acceptance and one full notice.
- While the peak run is active, use the demo accounts on staging to upload evidence, verify and approve submissions, send invitations to the mail sink, and export the roster. Record upload, approval, and export timings separately. Observe PHP workers, memory, database connections, slow queries, and any queue backlog. Optimise invitation delivery and merit recomputation if those requests miss the staging targets, then rerun the same workload.

## Recover and release

Restore a database backup and a matching copy of private storage into an isolated environment. Verify counts, read a restored evidence file through its authenticated route, and open a roster export. Keep a copy of the previous release and rehearse switching back with compatible code and data. Monitor HTTP 5xx, response time, disk space, and mail failures. If the deployment uses background jobs, supervise the worker and monitor failed jobs and queue age.

Open production registration after private evidence access, the 50-place race, the production-like 500-user run, dependency review, and the backup restore have passed. Record the staging host configuration used for the capacity result.
