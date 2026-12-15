# Project Apex · 15 December 2026

## Pause during third pass

The user requested a backup and pause with 10% left. Work saved on local branch `backup/apex-20261215`. No main push or deployment. The earlier main and GitHub tip was 632606c. Leave original unrelated files listed below alone. The local bundle under storage/apex-backups is private and includes Git history. Keep it out of uploads.

Third pass is work in progress. Migration 06 adds moderation assignment and escalation, account settings and audit events, alert windows, retained notes, hints and path versions. Controllers and UI cover confirmed bulk review, recovery and optional email codes, account exports and closure, period scores, public profiles, mentions, topic alerts, onboarding, date-filtered reports, paginated answers, opt-in study cards, folder changes, revisioned paths and readiness. Mail is gated by ACCOUNT_MAIL_ENABLED and a configured mailer. External integrations remain disabled. Railway start script now selects a separate SQLite runtime path and supports a mounted volume. The repository snapshot remains tracked and unchanged. Review storage, an initial admin and the fresh installation flow before deploying.

The latest production build succeeded. The new isolated MySQL run passed six races including claims, checked the new query paths and restored 31 tables. The latest Chrome run timed out in tests/Browser/review.mjs at the path completion button (line 110). Earlier captures may be mixed across runs. Prior 58-test results do not certify the newest edits. Start by rerunning the PHP suite and diagnosing the Chrome timeout. Add focused tests for all new workflows, including authorization, challenge and reset failure cases, bulk conflicts, retention, dates, deep links, and profile privacy. Check case version handling on re-review, pagination and path links, accessibility, translation coverage, data safety and production startup. Format changed PHP, audit dependencies, rebuild and update roadmap and quality evidence.

When resumed, the requested sequence is to finish and verify the work, push the reviewed changes to GitHub main, wait at least one minute, then verify https://student-qa-production.up.railway.app/ including /ready and the new assets. The user confirmed this is a demo or backed up and authorized main. Before deployment the home page returned 200 with app-DQ8sEi5y.css and app-Bf2Jgbj3.js. No Railway management credentials available locally.

## Previous checkpoint

Source of scope is the complete Variant 24 mandate in the conversation. Neither AGENTS.md nor Student_QA_Astra_Master_Prompt.md was found in the checkout. Initial branch main had untracked .agents/, course report, two adaptation scripts and skills-lock.json. Preserve those and database/database.sqlite. No deployment, push or migration on an existing database.

Checkpoint after the second implementation pass. Source changes remain uncommitted. The release is incomplete. See the trace matrix and workstream status in roadmap.md. See architecture.md for local execution and deployment gates.

The first pass implemented P0 safeguards, P1 shell, public discovery and composer, P2 search, prospective reputation history and notification choices, P3 private study, recall, topic graph, routing and sequences. P4 deferred. P5 includes browser, query and migration checks. Guest, student, moderator and administrator are still distinct. No provider or outbound delivery configured.

Second pass completed workstream 2 and local checks for workstream 1. Five migrations have now run in isolation. Laragon MySQL 8.4.3 is installed outside PATH. Run the standalone launcher in architecture.md to verify rollback, competing edits, votes, moderation, administrator changes and recovery. It caught a foreign key index issue in migration 02, now fixed. Migration 05 adds private edit history and closed-state preservation. Browser and PHP tests exercise review tokens, private comparisons and file cleanup. The release preflight was tested with synthetic records only.

Next implementation task is workstream 3, starting with case assignment, escalation and rationale on the moderation queue. Reuse the locked review checks and add concurrent claim tests. Keep host-specific checks separate. Do not point RefreshDatabase at a real database, replace the tracked SQLite file, seed a shared DB or deploy.

For a complete file inventory use git diff --name-only and git ls-files --others --exclude-standard, separating the original untracked entries listed above. Source groups, tests and screenshot names are in roadmap.md.
