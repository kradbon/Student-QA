# Project Apex · 16 December 2026

## Landing page and third student

The public page now has an illustrated search area, subject links, recent discussions, a sample recall card and expandable answers in all three languages. The Apex demo adds Farid Karimov once. His position follows the same score and name ordering as every other student.

## Leaderboard update

The leaderboard now shows numbered podium cards, a first-place crest and a persistent pause control. The signed-in rank panel wraps at tablet widths. Mobile search shows an empty state and keeps the selected period when cleared. See the [quality record](quality-report.md) for the local checks and screenshots.

## Third pass ready for release

The pre-release checkpoint is a6c57ed. The new tests and the full browser workflow passed, including path progress and the narrow weekly leaderboard. See [quality evidence](quality-report.md), [remaining work](roadmap.md), [permissions](permissions.md) and [installation and recovery](architecture.md).

The Railway startup script initializes a separate database and creates subjects when needed. The original demo service provisions three students, a moderator and an administrator. See [installation and recovery](architecture.md). Confirm durable storage before relying on it for real records. The checkout SQLite snapshot, local backup bundle and unrelated coursework are excluded from this change.
