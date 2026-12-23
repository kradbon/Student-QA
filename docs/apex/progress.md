# Project Apex · 23 December 2026

## Landing page and third student

The public page now has an illustrated search area, subject links, recent discussions, a sample recall card and expandable answers in all three languages. The Apex demo adds Farid Karimov once. His position follows the same score and name ordering as every other student.

## Leaderboard update

The leaderboard now shows numbered podium cards, a first-place crest and a persistent pause control. The signed-in rank panel wraps at tablet widths. Mobile search shows an empty state and keeps the selected period when cleared. See the [quality record](quality-report.md) for the local checks and screenshots.

## Third pass ready for release

The pre-release checkpoint is a6c57ed. The new tests and the full browser workflow passed, including path progress and the narrow weekly leaderboard. See [quality evidence](quality-report.md), [remaining work](roadmap.md), [permissions](permissions.md) and [installation and recovery](architecture.md).

## Vercel deployment

[Vercel demo setup](vercel.md) covers automatic SQLite initialization, role access and file uploads. Each Vercel instance has its own temporary data. Local development uses database/apex.sqlite. InstallationTest covers submission, moderation, an answer and a vote with the Apex demo accounts. Live hosting remains unverified.
