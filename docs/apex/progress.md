# Project Apex · 15 December 2026

## Third pass ready for release

The pre-release checkpoint is a6c57ed. The new tests and the full browser workflow passed, including path progress and the narrow weekly leaderboard. See [quality evidence](quality-report.md), [remaining work](roadmap.md), [permissions](permissions.md) and [installation and recovery](architecture.md).

The Railway startup script initializes a separate database, creates subjects when needed and leaves user creation to registration and the administrator console. Confirm durable storage before relying on it for real records. The checkout SQLite snapshot, local backup bundle and unrelated coursework are excluded from this change.
