# Architecture

Laravel web routes use sessions, SetLocale, EnsureActiveAccount and role middleware. Controllers authorize through policies and delegate domain rules to services. Eloquent migrations are authoritative. The SQL coursework files do not drive the runtime.

Users own questions and answers. Each question belongs to one category, owns answers and optionally references one accepted answer. Votes, reports, moderation logs and reputation sources use polymorphic relations. A published question may be closed and remains readable. Editing returns a question to pending. Pending can be approved or rejected. Hiding reverses associated votes and acceptance. Restoration does not manufacture prior votes. Use a consistent parent-question lock before answer mutations. SQLite tests cannot prove InnoDB locking behavior.

## Additive migrations

The six migrations dated 2026_12_15 add tables, columns and indexes without rewriting application data.

- 010000 links users to study_items with a question and optional answer. The student and source_key pair is unique. Folder names group items without a shared folder ACL. Position is ascending, ties go to the newest ID. A card stores one prompt and solution per item. Due dates are UTC. The first remembered interval is one day, subsequent intervals double up to 180 days. Again schedules ten minutes and resets the interval. Editing a card restarts it. Hiding suspends access and restoration makes items available again.
- 010000 also adds reputation_changes. The existing unique transaction remains the effective points for each event. New nonzero differences append previous points, signed delta, actor and time in the balance transaction. History starts at rollout. No historical transactions are invented. A restriction on deleting referenced transactions protects history and must be addressed explicitly before account erasure.
- 020000 adds nullable submission UUIDs and a format bit. Legacy posts render as escaped text until edited. The same form submission key reuses the original post without duplicating uploads or answer alerts. Old clients may omit keys. The editor opts into sessionStorage by user and post. A successful redirect clears the matching draft. Logout clears drafts in the current tab. Files are never stored there.
- 030000 adds nullable content_language, a question_topics pivot for up to three additional categories and topic_follows. Category deletion is restricted if referenced. The atlas shows at most six co-occurring categories among the last 100 linked public posts. It makes no claims about prerequisites. Follows enable an on-page queue of five oldest open questions from others, prioritizing primary categories with a public accepted contribution in that set. No outbound alerts.
- 040000 adds muted_events and immutable paths of two to six public solved questions. The path is unavailable if any step disappears, becomes private or loses its published accepted answer. Each user advances or reverses one step per action. Archive preserves progress. Editors publish replacements for changed sequences.
- 050000 adds revision counters, a closed-state flag and private post_revisions. Each edit records changed fields, editor and UTC time in the same transaction. History begins at rollout and cascades with the source. Comparisons show escaped source text, subject labels and attachment names. No archived binaries. Question and answer edits require a revision token. Staff decisions compare a fresh token under lock. Repeated edits and hide/restore cycles invalidate old forms even when the text returns to a previous value. Refresh old tabs after migration.
- 060000 adds review assignments, escalations and case versions, account events, participation preferences and alert windows, path revisions, hints and card sharing. Application deletion of a question or answer copies nonempty personal notes into retained_notes before cascading the study items. Private notes remain available for export and explicit deletion. A direct SQL delete skips that application step.

Both direct and reported hides preserve a closed question's state. An edit of a closed question also preserves closure through rejection and resubmission. Older hidden rows have no reliable record of closure and retain the previous published fallback. Check those manually before restoration. Votes and acceptance remain revoked after a hide.

On local disks, private post uploads are removed on transaction rollback. After successful deletion of a post, local files are removed only if no attachment record references the path. Question deletion includes its answers. For interrupted operations, `php artisan attachments:prune` reports the number of unreferenced generated filenames older than 24 hours. Review the database and private storage pairing and take backups before using `--apply`. This is a manual maintenance command. It skips unknown names, avatars, other disks and subdirectories.

## Data and operations

Read public questions through Question::publiclyVisible. Closed threads remain readable. OpenGap excludes closed threads and ignores hidden answers. Solved requires the selected published answer to belong to the question. Category and phrase filters are parameterized. MySQL uses the existing full-text index alongside literal matching. SQLite registers a Unicode case-folding function per search. Literal matching scans on large data sets. Verify EXPLAIN and ranking with isolated MySQL before scaling. SimilarQuestionService remains a separate keyword candidate lookup.

ProtectResponses supplies private no-store for authenticated responses, request IDs, frame, MIME and referrer headers, and a nonce-based script policy outside Vite hot mode. Prefer trusted proxy CIDRs. The container default assumes a sealed ingress and only accepts forwarded address, scheme and port. Do not expose PHP directly with wildcard proxy trust. Production disables debug and defaults cookies to Secure. No external model, service worker or new queue requirement.

## Local reproduction in PowerShell

Use an existing configured checkout with bootstrap/cache/config.php absent and no public/hot file. Create a local .env from .env.example and generate a key only for a new installation. Never overwrite an existing key. Run from the repository root.

```powershell
composer install
npm.cmd ci
php artisan test
npm.cmd run build
node tests/Browser/review.mjs
```

Browser review uses installed Chrome or CHROME_PATH, creates an isolated database under storage/framework/testing, and starts and stops a loopback server. Screenshots contain fixture data only. For an interactive disposable copy, run these commands in a new PowerShell window with no cached config.

```powershell
$env:APP_ENV='local'
$env:DB_CONNECTION='sqlite'
$env:DB_URL='null'
$env:DB_DATABASE=(New-Item -ItemType File -Path ("storage/framework/testing/" + [guid]::NewGuid() + ".sqlite") -ErrorAction Stop).FullName
$env:SESSION_DRIVER='database'
$env:CACHE_STORE='array'
$env:QUEUE_CONNECTION='sync'
$env:MAIL_MAILER='array'
php artisan migrate --seed
php artisan serve --host=127.0.0.1
```

## Deployment gate

### Optional compatibility test for MySQL

With uncached configuration, PHP pdo_mysql and MySQL 8.4 binaries installed, run the following from the repository root. Supply the bin directory for your installation.

```powershell
php tests/MySQL/rehearse.php C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin
```

The launcher starts a separate loopback-only mysqld with its own temporary directory, random credentials and two generated schemas. It verifies the server data directory before migrations. Each pair of HTTP workers has to appear in InnoDB lock waits before the coordinator releases the contested row. The launcher exports synthetic data with mysqldump, restores it into the second schema, compares every table's rows and shuts down the server. No existing database, demo seeding, network service or RefreshDatabase override is needed. The test stores a 4 MiB attachment, verifies it across a reconnect and compares its contents after restore. Test recovery of any legacy disk files separately.

### Before release

Follow the [Vercel deployment guide](vercel.md) for environment variables, migrations, initialization, recovery and validation. The container serves only the public directory. Sessions, cache and uploads use SQLite. The local database persists at database/apex.sqlite. On Vercel it is disposable and scoped to one instance.

The 2026_12_23 migration adds upload_contents. Each row is linked to a question attachment, answer attachment or user. Database attachment writes participate in the parent transaction and foreign keys remove the contents on deletion. Avatar replacements update the user's payload and invalidate the old URL. Account closure clears the avatar. Existing local files require a separate transfer.

Run `php artisan apex:preflight` in the release environment. It checks production mode, HTTPS configuration, cookie security, storage, SQLite paths and known demo identities. Check the live domain, signed-in access, role boundaries, and asset delivery separately. Use a local installation when the demo must retain changes.
