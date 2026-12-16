# Quality record

## Leaderboard review on 2026-12-16

- The isolated SQLite suite passed 82 tests and 743 assertions. LeaderboardTest covers empty and partial podiums, the three-place limit, search and the personal rank shortcut.
- The production build passed. The browser review completed 29 captures with no browser errors, selected axe violations or detected page overflow. Chrome checked the all-time leaderboard in English, Russian and Tajik at eight widths from 320 to 1920 px.
- Space paused the animations, the setting persisted across a period change and Enter resumed them. The reduced-motion check found no leaderboard animations and a hidden motion control. A mobile search with no matches was cleared without losing the weekly period.
- The [weekly desktop](screens/weekly.png), [weekly phone](screens/weekly-mobile.png), [dark tablet](screens/leaderboard-dark.png) and [dark phone](screens/leaderboard-dark-mobile.png) captures use synthetic scores and reduced motion. These local checks cover Chrome. Screen-reader and other browser checks remain open.

## Third pass on 2026-12-15

- The in-memory SQLite suite passed 77 tests and 678 assertions. InstallationTest covers the first administrator, preserved subjects, the first published question and an incomplete asset build. AccountLifecycleTest, CaseReviewTest, DiscoveryTest and StudyPrivacyTest cover recovery, session changes, conflicting reviews, reporting dates, answer links, alert limits, path replacement, sharing and retention.
- The isolated MySQL 8.4.3 rehearsal passed the migration round trip, six concurrency scenarios and a restore comparison of all 31 tables. A 500-row search fixture still showed scans for both PHP and the short Cyrillic query. Measure on representative data before scaling.
- The production build produced 129.29 kB CSS and 7.33 kB JavaScript. Chrome completed 27 captures, including the [weekly podium at 320 px](screens/weekly-mobile.png) and [date-filtered dashboard](screens/analytics.png). The path step succeeded. No browser errors, selected axe violations or tested page overflow remained. Accessibility checks were sampled.
- Composer validation, Composer lockfile audit, npm audit, Pint on changed PHP, JavaScript syntax checks and the tracked diff check passed. There are 98 routes in the filtered route list. Mail tests used local transports. Hosting persistence, live mail delivery, assistive technology and full file recovery require separate verification.

## Second pass on 2026-12-15

| Check | Result |
|---|---|
| `php artisan test` | Exit 0, 58 tests and 441 assertions on isolated SQLite. Includes six post integrity tests and three release configuration tests. |
| `php tests/MySQL/rehearse.php C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin` | Exit 0, MySQL 8.4.3. All five Apex migrations down and up, legacy accepted answer and balance preserved, Cyrillic and literal search, five pairs of concurrent HTTP workers and a 28-table SQL dump and restore. |
| `npm.cmd run build` | Exit 0 outside the sandbox after a sandbox spawn error. CSS 128.88 kB / 23.93 gzip, JS 7.33 / 2.64 gzip. |
| `node tests/Browser/review.mjs` | Exit 0, 24 captures, no reported browser errors, selected axe violations or viewport overflow. Added [private edit comparison](screens/revisions.png) and [pending review](screens/moderator.png), followed by successful approval. |
| Pint on second-pass PHP, `node --check tests/Browser/review.mjs`, `git diff --check` | Passed. The route list contains 82 entries. |

The first MySQL rollback failed because InnoDB relied on questions_submission for the user foreign key. Migration 02 now ensures a replacement index before dropping it. The harness checks completion explicitly because an exception during application bootstrap could otherwise leave a partial schema with a successful process exit. Shutdown has its own timeout.

The worker coordinator verifies that both requests wait on InnoDB locks before releasing the row. Competing edits and competing moderation decisions each returned one 302 and one 409. Both independent votes and the repeated toggle pair returned two 302 responses with correct balances and journal deltas. Mutual demotion returned one 302 and one 403, leaving one active administrator. These are selected races on synthetic fixtures. Large-scale query cost, hosted ingress, durable volumes, actual account remediation and paired database/file recovery remain unverified.

Chrome occasionally missed input immediately after changing viewport or switching roles. The current suite reads the revision link destination, navigates to it, focuses logout and uses native form submission for logout, staff login and approval. It verifies the success notice and removal from the queue. End-to-end keyboard activation for these specific controls still needs a separate manual check. No real account or production database was used. The preflight command was exercised against synthetic data only.

## First pass

Baseline on 2026-12-15. php artisan test exited 0 with 30 tests and 170 assertions using SQLite memory. npm.cmd run build failed inside the sandbox with spawn EPERM (1), then exited 0 outside. CSS 172.06 kB / 29.46 gzip, JS 2.27 / 1.00. QueryBudgetTest baseline on 12 questions and 12 answers, guest landing 9, signed-in feed 10, signed-in detail 25. The first cold route pays for the settings lookup. Browser fixtures use a fresh SQLite file, demo-only data and local Chrome. See screens/before-*.png. Axe flagged contrast and brand label mismatch. No field performance data.

### First-pass checks

| Command | Exit | Evidence |
|---|---:|---|
| php artisan test | 0 | 49 tests, 360 assertions. SQLite memory, with a preflight check before RefreshDatabase. |
| npm.cmd run build | 0 | Vite 8.3.7, CSS 128.84 kB / 23.92 gzip, JS 7.33 / 2.64 gzip. Combined gzip 26.56 versus 30.46 kB baseline. |
| php vendor/bin/pint --test on changed application, config, migration and test PHP files | 0 | Passed after Pint formatting. Blade and translation arrays excluded. No separate static analyzer installed. |
| node --check resources/js/app.js, resources/js/editor.js and tests/Browser/review.mjs individually | 0 | Syntax checks passed. |
| git diff --check | 0 | Tracked diff passed. Tracked database remains unchanged. |
| npm.cmd audit | 0 | No reported vulnerabilities. |
| composer audit --locked --format=plain | 0 | Initially 43 advisories in eight packages (exit 1). First update left one. A second patch-only Symfony update resolved it. Final audit reported none. The registry intermittently timed out during earlier checks. |
| php artisan route:list --except-vendor --json | 0 | 80 entries including framework routes. |
| node tests/Browser/review.mjs | 0 | Clean final Chrome run, 23 captures plus three earlier baseline screenshots. No reported JS, HTTP, page overflow or selected axe violations in the final run. |

The first Composer dry run used `composer update guzzlehttp/guzzle laravel/framework laravel/pint league/commonmark nesbot/carbon symfony/http-kernel symfony/mailer symfony/routing --with-dependencies --minimal-changes --no-interaction --dry-run`. Applied without --dry-run and with --no-progress, then ran `composer update symfony/http-kernel symfony/http-foundation --with-all-dependencies --patch-only --no-interaction --no-progress`. Laravel is now 13.46.0. Review Composer itself separately, as the registry warned about the local CLI version.

QueryBudgetTest uses one request sequence with the settings cache warmed after the first request. Run `$env:SHOW_QUERIES=1; php artisan test --filter=QueryBudgetTest`. Landing 11 vs 9 baseline, feed 7 vs 10, detail 14 vs 25. Limits 13 / 9 / 14. Landing adds live topics, registration visibility and a separately selected solved thread. Detail now reuses parent models in answer policies. Counts do not measure SQL cost. No field Web Vitals or MySQL benchmarks.

MigrationSafetyTest rolls back all four new migrations on disposable SQLite, inserts representative posts, acceptance and balances, then reapplies and checks preservation. Actual concurrent operations and MySQL-specific queries remain unverified. Tests cover retries and stale state, private cross-user access, hidden content, notification choices, CSV formula handling, Markdown, language filters, graph, paths and scheduling.

### First-pass visual review

See [baseline home](screens/before-home.png), [new light home](screens/home-light.png), [dark home](screens/home.png), [mobile Tajik](screens/feed-tj.png), [English feed](screens/feed-en.png), [Russian feed](screens/feed-ru.png), [atlas](screens/atlas.png), [paths](screens/paths.png), [private notes](screens/library.png), [recall](screens/review.png), [accepted answer](screens/solved-dark.png), [moderator](screens/moderator.png) and [admin](screens/admin.png). Screens contain synthetic test records only. The later harness adds multilingual questions and connections to exercise nonempty states.

Manual inspection found a legacy white gradient on the dark accepted answer even when automated checks missed body contrast. The rule was removed and the browser test now checks its absence. The duplicate featured row, clipped mobile topic selector, brand naming, footer contrast and command label were corrected. Earlier browser runs failed during staff role switching and axe injection after CSP was added. The final harness uses a real account-menu keyboard logout, explicit fixture form filling and native staff form submission, and evaluates axe through the test browser. Student login uses typing and click. Command shortcuts, Escape, preview, draft opt-in, follow, progress, save, edit, reveal and grading ran in Chrome.

Checked 320, 375, 390, 768, 1024, 1280, 1440 and 1920 viewport widths for selected flows. Screenshots cover selected locale/theme combinations. No full theme × locale × viewport matrix, assistive technology, throttled connection or field certification.

## Internal review scores

| Category | /5 | Evidence and remaining concern |
|---|---:|---|
| Visual consistency | 4 | Reviewed both themes. Legacy staff surfaces still have overrides. |
| Task usability | 4 | Keyboard and student practice flow checked. Further onboarding work remains. |
| Functionality | 3 | Core learning cycle works. Full staff, account and collaboration scope remains open. |
| Accessibility | 3 | Axe and responsive checks passed on sampled states. Screen-reader and zoom review outstanding. |
| Localization | 3 | New catalog parity and Cyrillic search verified. Plurals and legacy error wording need review. |
| Security | 3 | Nested checks, CSP, audit and role tests. Hosting, demo accounts, file lifecycle and session controls remain release gates. |
| Integrity | 3 | Unique keys, journal, status checks and migration round trip. InnoDB concurrency still untested. |
| Performance | 4 | Smaller total compressed assets and fewer feed/detail queries. Large-set scans need measurement. |
| Maintainability | 3 | Form Request, services and reusable Blade components. Legacy CSS and long views remain. |
| Reliability | 3 | Isolated tests and browser workflow passed. Restore drills and production observability pending. |
| Test coverage | 4 | 19 additional tests and a browser suite. No claim about coverage percentage. |
